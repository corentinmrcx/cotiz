<?php

namespace App\Services;

use App\Enums\ModeleMail;
use App\Mail\AttestationPaiementMail;
use App\Models\Adhesion;
use Illuminate\Support\Facades\Storage;

class EnvoyeurAttestation
{
    public function __construct(
        private GenerateurAttestation $generateur,
        private ComposeurMail $composeur,
        private ConfigurateurTransportSmtp $configurateur,
    ) {}

    public function envoyer(Adhesion $adhesion): void
    {
        $chemin = $this->generateur->generer($adhesion);
        $this->configurateur->appliquerReglages();

        DestinatairesAdhesion::envoiPour($adhesion)->send(new AttestationPaiementMail(
            objet: $this->composeur->objet(ModeleMail::AttestationPaiement, $adhesion),
            corpsHtml: $this->composeur->corpsHtml(ModeleMail::AttestationPaiement, $adhesion),
            corpsTexte: $this->composeur->corpsTexte(ModeleMail::AttestationPaiement, $adhesion),
            cheminPdf: Storage::disk('data')->path($chemin),
            nomFichierPdf: basename($chemin),
        ));

        $envoyeeLe = now();

        foreach ($adhesion->adhesionsCouvertes() as $couverte) {
            $couverte->update(['chemin_attestation' => $chemin, 'date_envoi_attestation' => $envoyeeLe]);
        }
    }
}
