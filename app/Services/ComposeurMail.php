<?php

namespace App\Services;

use App\Enums\CleReglage;
use App\Enums\ModeleMail;
use App\Models\Adhesion;
use App\Models\Reglage;

class ComposeurMail
{
    public const VARIABLES = [
        'nom', 'prenom', 'saison', 'cotisation', 'nb_adultes', 'nb_enfants',
        'tarif_adulte', 'tarif_enfant_famille', 'tarif_enfant_seul', 'asso_nom', 'asso_email',
        'montant', 'date_reglement', 'mode_reglement',
    ];

    public function objet(ModeleMail $modele, Adhesion $adhesion): string
    {
        return $this->remplacerVariables(Reglage::valeur($modele->cleObjet(), ''), $adhesion, $modele);
    }

    public function corps(ModeleMail $modele, Adhesion $adhesion): string
    {
        return $this->remplacerVariables(Reglage::valeur($modele->cleCorps(), ''), $adhesion, $modele);
    }

    public function corpsHtml(ModeleMail $modele, Adhesion $adhesion): string
    {
        return NettoyeurHtmlMail::enHtml($this->corps($modele, $adhesion));
    }

    public function corpsTexte(ModeleMail $modele, Adhesion $adhesion): string
    {
        return NettoyeurHtmlMail::enTexte($this->corps($modele, $adhesion));
    }

    /**
     * Sur une attestation, {{montant}} est le total réglé par la personne, les
     * adhésions qu'elle paie pour d'autres comprises ; ailleurs, c'est le montant
     * encaissé de l'adhésion. Sans groupement, les deux sont égaux.
     *
     * @return array<string, string>
     */
    public function variables(Adhesion $adhesion, ?ModeleMail $modele = null): array
    {
        $saison = $adhesion->saison;

        $montant = $modele === ModeleMail::AttestationPaiement
            ? $adhesion->montantCouvert()
            : $adhesion->montant_encaisse;

        return [
            'nom' => mb_strtoupper($adhesion->nom),
            'prenom' => $adhesion->prenom ?? '',
            'saison' => $saison->libelle,
            'cotisation' => FormateurMontant::euros($adhesion->cotisation_calculee),
            'nb_adultes' => (string) $adhesion->nb_adultes,
            'nb_enfants' => (string) $adhesion->nbEnfants(),
            'tarif_adulte' => FormateurMontant::euros($saison->tarif_adulte),
            'tarif_enfant_famille' => FormateurMontant::euros($saison->tarif_enfant_famille),
            'tarif_enfant_seul' => FormateurMontant::euros($saison->tarif_enfant_seul),
            'asso_nom' => Reglage::valeur(CleReglage::AssoNom, ''),
            'asso_email' => Reglage::valeur(CleReglage::AssoEmailAffiche, ''),
            'montant' => FormateurMontant::euros($montant),
            'date_reglement' => $adhesion->date_reglement?->format('d/m/Y') ?? '',
            'mode_reglement' => $adhesion->libelleModeReglement(),
        ];
    }

    private function remplacerVariables(string $gabarit, Adhesion $adhesion, ?ModeleMail $modele = null): string
    {
        $texte = $gabarit;

        foreach ($this->variables($adhesion, $modele) as $variable => $valeur) {
            $texte = preg_replace('/\{\{\s*'.$variable.'\s*\}\}/', $valeur, $texte);
        }

        return preg_replace('/ {2,}/', ' ', $texte);
    }
}
