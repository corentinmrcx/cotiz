<?php

namespace App\Services;

use App\Dto\DonneesAttestation;
use App\Dto\LigneAttestation;
use App\Enums\CleReglage;
use App\Models\Adhesion;
use App\Models\Reglage;
use App\Models\Saison;

class RenduAttestation
{
    public function html(Adhesion $adhesion): string
    {
        return view('attestations.gabarit', [
            'attestation' => $this->donnees($adhesion),
            'police' => DataUri::policeMontserrat(),
        ])->render();
    }

    public function htmlFictif(Saison $saison): string
    {
        $adhesion = new Adhesion([
            'nom' => 'Dupont',
            'prenom' => 'Marie',
            'montant_encaisse' => 19,
            'date_reglement' => now()->subWeek(),
            'mode_reglement' => 'CB',
        ]);
        $adhesion->setRelation('saison', $saison);

        return $this->html($adhesion);
    }

    public function donnees(Adhesion $adhesion): DonneesAttestation
    {
        $saison = $adhesion->saison;
        $total = $adhesion->montantCouvert();

        return new DonneesAttestation(
            saison: $saison->libelle,
            adherent: $adhesion->prenomNom(),
            montant: FormateurMontant::eurosAvecCentimes($total),
            montantEnLettres: MontantEnLettres::euros($total),
            dateReglement: $adhesion->date_reglement?->format('d/m/Y') ?? '',
            modeReglement: $adhesion->libelleModeReglement(),
            lignes: $this->lignes($adhesion),
            assoNom: Reglage::valeur(CleReglage::AssoNom, ''),
            assoAdresse: Reglage::valeur(CleReglage::AssoAdresse, ''),
            assoEmail: Reglage::valeur(CleReglage::AssoEmailAffiche, ''),
            signataireNom: Reglage::valeur(CleReglage::AttestationSignataireNom, ''),
            signataireQualite: Reglage::valeur(CleReglage::AttestationSignataireQualite, ''),
            lieu: Reglage::valeur(CleReglage::AttestationLieu, ''),
            dateSignature: now()->format('d/m/Y'),
            couleur: $saison->couleur,
            logo: DataUri::depuisLeDisqueData(Reglage::valeur(CleReglage::AttestationLogo)),
            signature: DataUri::depuisLeDisqueData(Reglage::valeur(CleReglage::AttestationSignature)),
        );
    }

    /** @return list<LigneAttestation> */
    private function lignes(Adhesion $adhesion): array
    {
        return $adhesion->adhesionsCouvertes()
            ->map(fn (Adhesion $couverte) => new LigneAttestation(
                adherent: $couverte->prenomNom(),
                montant: FormateurMontant::eurosAvecCentimes($couverte->montant_encaisse),
                dateReglement: $couverte->date_reglement?->format('d/m/Y') ?? '',
                modeReglement: $couverte->libelleModeReglement(),
            ))
            ->all();
    }
}
