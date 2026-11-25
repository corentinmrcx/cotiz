<?php

namespace App\Services;

use App\Dto\DonneesAttestation;
use App\Enums\CleReglage;
use App\Models\Adhesion;
use App\Models\Reglage;

class RenduAttestation
{
    public function html(Adhesion $adhesion): string
    {
        return view('attestations.gabarit', [
            'attestation' => $this->donnees($adhesion),
            'police' => DataUri::policeMontserrat(),
        ])->render();
    }

    public function donnees(Adhesion $adhesion): DonneesAttestation
    {
        $saison = $adhesion->saison;

        return new DonneesAttestation(
            saison: $saison->libelle,
            adherent: $adhesion->prenomNom(),
            montant: FormateurMontant::eurosAvecCentimes($adhesion->montant_encaisse),
            montantEnLettres: MontantEnLettres::euros($adhesion->montant_encaisse ?? 0),
            dateReglement: $adhesion->date_reglement?->format('d/m/Y') ?? '',
            modeReglement: $adhesion->libelleModeReglement(),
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
}
