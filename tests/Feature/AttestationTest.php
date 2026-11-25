<?php

namespace Tests\Feature;

use App\Enums\CleReglage;
use App\Enums\StatutAdhesion;
use App\Exceptions\AttestationImpossible;
use App\Livewire\Adhesions\Liste;
use App\Livewire\Reglages\Attestations;
use App\Livewire\Reglages\Parametres;
use App\Mail\AttestationPaiementMail;
use App\Models\Adhesion;
use App\Models\Reglage;
use App\Models\Saison;
use App\Services\EnvoyeurAttestation;
use App\Services\GenerateurAttestation;
use App\Services\RenduAttestation;
use Database\Seeders\ReglageSeeder;
use Database\Seeders\SaisonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AttestationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SaisonSeeder::class, ReglageSeeder::class]);
        Reglage::definir(CleReglage::ExpediteurNom, 'Foyer de Soudron');
        Reglage::definir(CleReglage::ExpediteurEmail, 'contact@exemple.org');
        Reglage::definir(CleReglage::SmtpHost, 'smtp.exemple.org');
        Reglage::definir(CleReglage::AttestationSignataireNom, 'Camille Martin');
        Storage::disk('data')->put('visuels/attestation-signature.png', UploadedFile::fake()->image('signature.png')->getContent());
        Reglage::definir(CleReglage::AttestationSignature, 'visuels/attestation-signature.png');
    }

    public function test_une_adhesion_envoyee_et_payee_peut_recevoir_une_attestation(): void
    {
        $this->assertSame([], $this->adhesionPayee()->manquesPourAttestation());
    }

    public function test_chaque_condition_manquante_est_signalee(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update([
            'statut' => StatutAdhesion::AEnvoyer,
            'montant_encaisse' => 0,
            'date_reglement' => null,
            'mode_reglement' => '',
        ]);

        $this->assertSame([
            'la carte d\'adhérent doit d\'abord avoir été envoyée',
            'le montant encaissé n\'est pas renseigné',
            'la date de règlement n\'est pas renseignée',
            'le mode de règlement n\'est pas renseigné',
        ], $adhesion->refresh()->manquesPourAttestation());
    }

    public function test_une_carte_en_echec_ne_permet_pas_d_attestation(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update(['statut' => StatutAdhesion::Echec]);

        $this->assertSame(['la carte d\'adhérent doit d\'abord avoir été envoyée'], $adhesion->refresh()->manquesPourAttestation());
    }

    public function test_l_attestation_reprend_le_paiement_reel_et_le_signataire(): void
    {
        $html = app(RenduAttestation::class)->html($this->adhesionPayee());

        $this->assertStringContainsString('<strong>Marie DUPONT</strong> a réglé la somme de', $html);
        $this->assertStringContainsString('19,50 €</span> (dix-neuf euros et cinquante centimes)', $html);
        $this->assertStringContainsString('au titre de la cotisation d\'adhésion au Foyer de Soudron pour la saison 2025-2026', $html);
        $this->assertStringContainsString('<strong>Carte bancaire</strong>', $html);
        $this->assertStringContainsString('<strong>16/08/2025</strong>', $html);
        $this->assertStringContainsString('Camille Martin, trésorière de l\'association Foyer de Soudron', $html);
        $this->assertStringContainsString('Fait à Soudron, le '.now()->format('d/m/Y'), $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
    }

    public function test_un_adherent_sans_prenom_est_nomme_par_son_seul_nom(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update(['prenom' => null]);

        $this->assertSame('DUPONT', app(RenduAttestation::class)->donnees($adhesion->refresh())->adherent);
    }

    public function test_la_generation_est_refusee_sans_ecrire_de_fichier_si_le_paiement_manque(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update(['date_reglement' => null]);

        try {
            app(GenerateurAttestation::class)->generer($adhesion->refresh());
            $this->fail('La génération aurait dû être refusée.');
        } catch (AttestationImpossible $refus) {
            $this->assertSame('Attestation 2526-001 impossible : la date de règlement n\'est pas renseignée.', $refus->getMessage());
        }

        $this->assertSame([], Storage::disk('data')->allFiles('attestations'));
        $this->assertNull($adhesion->refresh()->chemin_attestation);
    }

    public function test_la_generation_est_refusee_si_la_signature_n_est_pas_configuree(): void
    {
        Reglage::definir(CleReglage::AttestationSignataireNom, '');
        Storage::disk('data')->delete('visuels/attestation-signature.png');

        $this->expectExceptionMessage('le nom du signataire n\'est pas renseigné dans les Réglages ; l\'image de signature n\'est pas renseignée dans les Réglages');

        app(GenerateurAttestation::class)->generer($this->adhesionPayee());
    }

    public function test_l_attestation_est_generee_en_pdf_a4(): void
    {
        $adhesion = $this->adhesionPayee();

        $chemin = app(GenerateurAttestation::class)->generer($adhesion);

        $this->assertSame('attestations/2025-2026/AttestationPaiement_FoyerSoudron_2025-2026_DUPONT-Marie_2526-001.pdf', $chemin);
        $this->assertSame($chemin, $adhesion->refresh()->chemin_attestation);
        $pdf = Storage::disk('data')->get($chemin);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page[^s]/', $pdf));
    }

    public function test_l_envoi_joint_l_attestation_aux_destinataires_et_date_l_envoi(): void
    {
        $adhesion = $this->adhesionPayee();

        app(EnvoyeurAttestation::class)->envoyer($adhesion);

        $adhesion->refresh();
        $this->assertNotNull($adhesion->date_envoi_attestation);
        $this->assertSame(StatutAdhesion::Envoye, $adhesion->statut);
        Mail::assertSent(AttestationPaiementMail::class, function (AttestationPaiementMail $mail) use ($adhesion) {
            $mail->assertTo('marie@exemple.fr')->assertTo('pierre@exemple.fr')->assertHasBcc('contact@exemple.org');
            $mail->assertHasAttachment(Storage::disk('data')->path($adhesion->chemin_attestation), ['as' => basename($adhesion->chemin_attestation), 'mime' => 'application/pdf']);
            $mail->assertSeeInHtml('montant de 19,50 €');

            return $mail->objet === 'Attestation de paiement de votre adhésion 2025-2026 — Foyer de Soudron';
        });
    }

    public function test_un_envoi_refuse_n_envoie_aucun_mail(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update(['statut' => StatutAdhesion::AEnvoyer]);

        Livewire::test(Liste::class)
            ->call('envoyerAttestation', $adhesion->id)
            ->assertSet('message', null)
            ->assertSet('erreur', 'Attestation 2526-001 impossible : la carte d\'adhérent doit d\'abord avoir été envoyée.');

        Mail::assertNothingSent();
        $this->assertNull($adhesion->refresh()->date_envoi_attestation);
    }

    public function test_un_echec_smtp_est_affiche_sans_dater_l_envoi_ni_toucher_au_statut_de_la_carte(): void
    {
        Reglage::definir(CleReglage::SmtpHost, null);
        $adhesion = $this->adhesionPayee();

        Livewire::test(Liste::class)
            ->call('envoyerAttestation', $adhesion->id)
            ->assertSet('erreur', 'Échec de l\'envoi de l\'attestation 2526-001 : SMTP non configuré : renseigner le serveur et l\'adresse de l\'expéditeur dans les Réglages.');

        Mail::assertNothingSent();
        $adhesion->refresh();
        $this->assertNull($adhesion->date_envoi_attestation);
        $this->assertSame(StatutAdhesion::Envoye, $adhesion->statut);
    }

    public function test_deux_homonymes_ont_chacun_leur_attestation(): void
    {
        $premier = $this->adhesionPayee();
        $homonyme = $this->adhesionPayee();
        $homonyme->update(['montant_encaisse' => 8]);

        $cheminPremier = app(GenerateurAttestation::class)->generer($premier);
        $cheminHomonyme = app(GenerateurAttestation::class)->generer($homonyme->refresh());

        $this->assertNotSame($cheminPremier, $cheminHomonyme);
        Storage::disk('data')->assertExists($cheminPremier);
        Storage::disk('data')->assertExists($cheminHomonyme);
    }

    public function test_une_erreur_du_serveur_smtp_est_affichee_sans_dater_l_envoi(): void
    {
        $adhesion = $this->adhesionPayee();
        Mail::shouldReceive('purge');
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP injoignable'));

        Livewire::test(Liste::class)
            ->call('envoyerAttestation', $adhesion->id)
            ->assertSet('erreur', 'Échec de l\'envoi de l\'attestation 2526-001 : SMTP injoignable');

        $adhesion->refresh();
        $this->assertNull($adhesion->date_envoi_attestation);
        $this->assertSame(StatutAdhesion::Envoye, $adhesion->statut);
    }

    public function test_un_renvoi_met_a_jour_la_date_affichee_dans_la_liste(): void
    {
        $adhesion = $this->adhesionPayee();
        $this->travelTo(now()->setDate(2025, 9, 1)->setTime(10, 0));
        Livewire::test(Liste::class)->call('envoyerAttestation', $adhesion->id);

        $this->travelTo(now()->setDate(2025, 9, 15)->setTime(18, 30));
        Livewire::test(Liste::class)
            ->call('envoyerAttestation', $adhesion->id)
            ->assertSee('Attestation envoyée le 15/09/2025 18:30')
            ->assertSee('Renvoyer l&#039;attestation', false);

        Mail::assertSentCount(2);
        $this->assertSame('2025-09-15 18:30', $adhesion->refresh()->date_envoi_attestation->format('Y-m-d H:i'));
    }

    public function test_l_envoi_depuis_la_liste_confirme_le_succes(): void
    {
        $adhesion = $this->adhesionPayee();

        Livewire::test(Liste::class)
            ->call('envoyerAttestation', $adhesion->id)
            ->assertSet('message', 'Attestation 2526-001 envoyée.')
            ->assertSet('erreur', null);

        Mail::assertSentCount(1);
    }

    public function test_l_apercu_d_une_adhesion_payee_ouvre_le_pdf(): void
    {
        $this->get(route('attestations.generer', $this->adhesionPayee()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Mail::assertNothingSent();
    }

    public function test_l_apercu_d_une_adhesion_non_eligible_renvoie_vers_la_liste_avec_le_motif(): void
    {
        $adhesion = $this->adhesionPayee();
        $adhesion->update(['montant_encaisse' => null]);

        $this->get(route('attestations.generer', $adhesion))
            ->assertRedirect(route('adhesions'))
            ->assertSessionHas('erreur', 'Attestation 2526-001 impossible : le montant encaissé n\'est pas renseigné.');
    }

    public function test_une_adhesion_inexistante_renvoie_404(): void
    {
        $this->get('/adhesions/999/attestation')->assertNotFound();
    }

    public function test_l_apercu_fictif_s_affiche_sans_donnee_reelle(): void
    {
        $this->get(route('attestations.apercu'))->assertOk()->assertSee('Marie DUPONT');
    }

    public function test_la_liste_n_affiche_les_actions_d_attestation_que_si_elles_sont_possibles(): void
    {
        $payee = $this->adhesionPayee();
        $nonPayee = $this->adhesionPayee('Martin');
        $nonPayee->update(['mode_reglement' => null]);

        Livewire::test(Liste::class)
            ->assertSee(route('attestations.generer', $payee))
            ->assertDontSee(route('attestations.generer', $nonPayee))
            ->assertSee('Le mode de règlement n&#039;est pas renseigné', false);
    }

    public function test_les_reglages_des_attestations_sont_enregistres_avec_la_signature(): void
    {
        Livewire::test(Attestations::class)
            ->set('form.signataire_nom', 'Alex Durand')
            ->set('form.signataire_qualite', 'Trésorier')
            ->set('form.lieu', 'Soudron')
            ->set('form.signature', UploadedFile::fake()->image('cachet.jpg'))
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertSet('message', 'Réglages des attestations enregistrés.');

        $this->assertSame('Alex Durand', Reglage::valeur(CleReglage::AttestationSignataireNom));
        $this->assertSame('visuels/attestation-signature.jpg', Reglage::valeur(CleReglage::AttestationSignature));
        Storage::disk('data')->assertExists('visuels/attestation-signature.jpg');
        Storage::disk('data')->assertMissing('visuels/attestation-signature.png');
    }

    public function test_une_signature_qui_n_est_pas_une_image_est_refusee(): void
    {
        Livewire::test(Attestations::class)
            ->set('form.signature', UploadedFile::fake()->create('cachet.pdf', 10, 'application/pdf'))
            ->call('enregistrer')
            ->assertHasErrors(['form.signature']);

        $this->assertSame('visuels/attestation-signature.png', Reglage::valeur(CleReglage::AttestationSignature));
    }

    public function test_une_signature_de_plus_de_2_mo_est_refusee(): void
    {
        Livewire::test(Attestations::class)
            ->set('form.signature', UploadedFile::fake()->image('cachet.png')->size(2049))
            ->call('enregistrer')
            ->assertHasErrors(['form.signature']);
    }

    public function test_les_reglages_generaux_n_ecrasent_pas_ceux_des_attestations(): void
    {
        Livewire::test(Parametres::class)->call('enregistrer')->assertHasNoErrors();

        $this->assertSame('Camille Martin', Reglage::valeur(CleReglage::AttestationSignataireNom));
        $this->assertSame('visuels/attestation-signature.png', Reglage::valeur(CleReglage::AttestationSignature));
    }

    private function adhesionPayee(string $nom = 'Dupont'): Adhesion
    {
        $saison = Saison::active();
        $adhesion = $saison->adhesions()->create([
            'numero' => $saison->prochainNumero(), 'nom' => $nom, 'prenom' => 'Marie',
            'nb_adultes' => 2, 'nb_enfants_famille' => 1, 'nb_enfants_seuls' => 0, 'cotisation_calculee' => 19,
            'montant_encaisse' => 19.5, 'date_reglement' => '2025-08-16', 'mode_reglement' => 'CB',
            'statut' => StatutAdhesion::Envoye,
        ]);
        $adhesion->destinataires()->createMany([['email' => 'marie@exemple.fr'], ['email' => 'pierre@exemple.fr']]);

        return $adhesion->refresh();
    }
}
