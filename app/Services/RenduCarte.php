<?php

namespace App\Services;

use App\Dto\DonneesCarte;
use App\Enums\CleReglage;
use App\Models\Adhesion;
use App\Models\Reglage;

class RenduCarte
{
    public function html(Adhesion $adhesion): string
    {
        return view('cartes.gabarit', [
            'carte' => $this->donnees($adhesion),
            'police' => DataUri::policeMontserrat(),
            'coordonnees' => file_get_contents(resource_path('cartes/gabarit.css')),
            'largeur' => config('cotiz.carte.largeur'),
            'hauteur' => config('cotiz.carte.hauteur'),
            'espacement' => config('cotiz.carte.espacement_faces'),
        ])->render();
    }

    public function donnees(Adhesion $adhesion): DonneesCarte
    {
        $saison = $adhesion->saison;

        return new DonneesCarte(
            saison: str_replace('-', ' - ', $saison->libelle),
            nomComplet: $adhesion->nomComplet(),
            nom: mb_strtoupper($adhesion->nom),
            nbAdultes: $adhesion->nb_adultes,
            nbEnfants: $adhesion->nbEnfants(),
            cotisation: FormateurMontant::euros($adhesion->cotisation_calculee),
            tarifAdulte: FormateurMontant::euros($saison->tarif_adulte),
            tarifEnfantFamille: FormateurMontant::euros($saison->tarif_enfant_famille),
            tarifEnfantSeul: FormateurMontant::euros($saison->tarif_enfant_seul),
            assoNom: Reglage::valeur(CleReglage::AssoNom, ''),
            assoEmail: Reglage::valeur(CleReglage::AssoEmailAffiche, ''),
            assoAdresse: Reglage::valeur(CleReglage::AssoAdresse, ''),
            couleur: $saison->couleur,
            logo: DataUri::depuisLeDisqueData($saison->logo),
        );
    }
}
