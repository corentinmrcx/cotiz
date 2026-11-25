<?php

namespace App\Services;

use App\Enums\CleReglage;
use App\Exceptions\AttestationImpossible;
use App\Models\Adhesion;
use App\Models\Reglage;
use Illuminate\Support\Facades\Storage;

class GenerateurAttestation
{
    public function __construct(private RenduAttestation $rendu) {}

    public function generer(Adhesion $adhesion): string
    {
        $this->verifierQueLAttestationEstPossible($adhesion);

        $chemin = 'attestations/'.$adhesion->saison->libelle.'/'.$this->nomFichier($adhesion).'.pdf';
        $disque = Storage::disk('data');

        if (! $disque->exists(dirname($chemin))) {
            $disque->makeDirectory(dirname($chemin));
        }

        NavigateurChromium::charger($this->rendu->html($adhesion))
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->save($disque->path($chemin));

        $adhesion->update(['chemin_attestation' => $chemin]);

        return $chemin;
    }

    public function nomFichier(Adhesion $adhesion): string
    {
        return NormalisateurNomFichier::documentDAdhesion('AttestationPaiement', $adhesion).'_'.$adhesion->numero;
    }

    private function verifierQueLAttestationEstPossible(Adhesion $adhesion): void
    {
        $manques = [...$adhesion->manquesPourAttestation(), ...$this->manquesDansLesReglages()];

        if ($manques !== []) {
            throw new AttestationImpossible(sprintf('Attestation %s impossible : %s.', $adhesion->numero, implode(' ; ', $manques)));
        }
    }

    /** @return list<string> */
    private function manquesDansLesReglages(): array
    {
        $manques = [];

        if (blank(Reglage::valeur(CleReglage::AttestationSignataireNom))) {
            $manques[] = 'le nom du signataire n\'est pas renseigné dans les Réglages';
        }

        $signature = Reglage::valeur(CleReglage::AttestationSignature);

        if ($signature === null || ! Storage::disk('data')->exists($signature)) {
            $manques[] = 'l\'image de signature n\'est pas renseignée dans les Réglages';
        }

        return $manques;
    }
}
