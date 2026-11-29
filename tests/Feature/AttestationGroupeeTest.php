<?php

namespace Tests\Feature;

use App\Enums\CleReglage;
use App\Enums\ModeleMail;
use App\Enums\StatutAdhesion;
use App\Livewire\Adhesions\Formulaire;
use App\Livewire\Adhesions\Liste;
use App\Mail\AttestationPaiementMail;
use App\Models\Adhesion;
use App\Models\Reglage;
use App\Models\Saison;
use App\Services\ComposeurMail;
use App\Services\EnvoyeurAttestation;
use App\Services\RenduAttestation;
use Database\Seeders\ReglageSeeder;
use Database\Seeders\SaisonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AttestationGroupeeTest extends TestCase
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

    public function test_l_attestation_du_payeur_couvre_les_adhesions_qu_il_regle(): void
    {
        [$lydie, $brigitte] = $this->groupe();

        $donnees = app(RenduAttestation::class)->donnees($lydie->refresh());

        $this->assertSame('Lydie GUILLOUART', $donnees->adherent);
        $this->assertSame('16,00', $donnees->montant);
        $this->assertSame('seize euros', $donnees->montantEnLettres);
        $this->assertCount(2, $donnees->lignes);
        $this->assertSame(['Lydie GUILLOUART', 'Brigitte GUILLOUART'], array_column($donnees->lignes, 'adherent'));
        $this->assertSame(['8,00', '8,00'], array_column($donnees->lignes, 'montant'));
        $this->assertSame('Carte bancaire', $donnees->lignes[1]->modeReglement);

        $html = app(RenduAttestation::class)->html($lydie);
        $this->assertStringContainsString('Brigitte GUILLOUART', $html);
        $this->assertStringContainsString('Total réglé', $html);
        $this->assertStringContainsString('au titre des cotisations d\'adhésion', $html);
    }

    public function test_une_adhesion_seule_garde_une_attestation_inchangee(): void
    {
        $adhesion = $this->adhesion('Dupont', 'Marie');

        $donnees = app(RenduAttestation::class)->donnees($adhesion);
        $html = app(RenduAttestation::class)->html($adhesion);

        $this->assertCount(1, $donnees->lignes);
        $this->assertSame('8,00', $donnees->montant);
        $this->assertStringContainsString('au titre de la cotisation d\'adhésion', $html);
        $this->assertStringNotContainsString('Total réglé', $html);
    }

    public function test_une_adhesion_reglee_par_une_autre_n_emet_pas_d_attestation(): void
    {
        [$lydie, $brigitte] = $this->groupe();

        $this->assertSame([], $lydie->refresh()->manquesPourAttestation());
        $this->assertSame(
            ['elle est réglée par GUILLOUART Lydie, dont l\'attestation couvre déjà ce montant'],
            $brigitte->refresh()->manquesPourAttestation(),
        );
    }

    public function test_un_manque_sur_une_adhesion_couverte_bloque_l_attestation_du_groupe(): void
    {
        [$lydie, $brigitte] = $this->groupe();
        $brigitte->update(['statut' => StatutAdhesion::AEnvoyer]);

        $this->assertSame(
            [$brigitte->numero.' : la carte d\'adhérent doit d\'abord avoir été envoyée'],
            $lydie->refresh()->manquesPourAttestation(),
        );
    }

    public function test_l_envoi_date_l_attestation_sur_toutes_les_adhesions_couvertes(): void
    {
        [$lydie, $brigitte] = $this->groupe();

        app(EnvoyeurAttestation::class)->envoyer($lydie->refresh());

        $lydie->refresh();
        $brigitte->refresh();
        $this->assertNotNull($lydie->date_envoi_attestation);
        $this->assertNotNull($brigitte->date_envoi_attestation);
        $this->assertSame($lydie->chemin_attestation, $brigitte->chemin_attestation);

        Mail::assertSent(AttestationPaiementMail::class, function (AttestationPaiementMail $mail) {
            return $mail->hasTo('lydie@exemple.fr') && ! $mail->hasTo('brigitte@exemple.fr');
        });
    }

    public function test_le_mail_d_attestation_annonce_le_total_regle(): void
    {
        [$lydie] = $this->groupe();
        Reglage::definir(CleReglage::AttestationMailCorps, 'Montant : {{montant}} €');
        Reglage::definir(CleReglage::MailCorps, 'Montant : {{montant}} €');

        $composeur = app(ComposeurMail::class);

        $this->assertSame('Montant : 16 €', $composeur->corps(ModeleMail::AttestationPaiement, $lydie->refresh()));
        $this->assertSame('Montant : 8 €', $composeur->corps(ModeleMail::CarteAdherent, $lydie));
    }

    public function test_le_formulaire_refuse_une_payeuse_qui_creerait_une_chaine(): void
    {
        [$lydie, $brigitte] = $this->groupe();
        $claude = $this->adhesion('Brisson', 'Claude', 'claude@exemple.fr');

        Livewire::test(Formulaire::class, ['adhesion' => $claude])
            ->set('form.reglee_par_adhesion_id', $brigitte->id)
            ->call('enregistrer')
            ->assertHasErrors('form.reglee_par_adhesion_id');

        $this->assertNull($claude->refresh()->reglee_par_adhesion_id);

        Livewire::test(Formulaire::class, ['adhesion' => $claude])
            ->set('form.reglee_par_adhesion_id', $lydie->id)
            ->call('enregistrer')
            ->assertHasNoErrors();

        $this->assertSame($lydie->id, $claude->refresh()->reglee_par_adhesion_id);
    }

    public function test_une_adhesion_qui_regle_pour_d_autres_ne_peut_pas_etre_reglee_elle_meme(): void
    {
        [$lydie] = $this->groupe();

        Livewire::test(Formulaire::class, ['adhesion' => $lydie])
            ->assertSet('form.reglee_par_adhesion_id', null)
            ->assertSee('Cette adhésion règle aussi')
            ->assertDontSee('Réglée par');
    }

    public function test_la_liste_signale_le_groupe_et_retire_l_envoi_sur_l_adhesion_couverte(): void
    {
        [$lydie, $brigitte] = $this->groupe();

        Livewire::test(Liste::class)
            ->assertSee('Règle aussi '.$brigitte->numero)
            ->assertSee('Réglée par '.$lydie->numero)
            ->assertSee('Réglée par GUILLOUART Lydie');
    }

    public function test_la_suppression_du_payeur_rend_l_adhesion_couverte_autonome(): void
    {
        [$lydie, $brigitte] = $this->groupe();

        $lydie->delete();

        $this->assertNull($brigitte->refresh()->reglee_par_adhesion_id);
        $this->assertSame([], $brigitte->manquesPourAttestation());
    }

    /** @return array{0: Adhesion, 1: Adhesion} */
    private function groupe(): array
    {
        $lydie = $this->adhesion('Guillouart', 'Lydie', 'lydie@exemple.fr');
        $brigitte = $this->adhesion('Guillouart', 'Brigitte', 'brigitte@exemple.fr');
        $brigitte->update(['reglee_par_adhesion_id' => $lydie->id]);

        return [$lydie, $brigitte];
    }

    private function adhesion(string $nom, string $prenom, string $email = 'adherent@exemple.fr'): Adhesion
    {
        $saison = Saison::active();
        $adhesion = $saison->adhesions()->create([
            'numero' => $saison->prochainNumero(), 'nom' => $nom, 'prenom' => $prenom,
            'nb_adultes' => 1, 'nb_enfants_famille' => 0, 'nb_enfants_seuls' => 0, 'cotisation_calculee' => 8,
            'montant_encaisse' => 8, 'date_reglement' => '2025-08-16', 'mode_reglement' => 'CB',
            'statut' => StatutAdhesion::Envoye,
        ]);
        $adhesion->destinataires()->create(['email' => $email]);

        return $adhesion->refresh();
    }
}
