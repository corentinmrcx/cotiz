<?php

namespace App\Http\Controllers;

use App\Exceptions\AttestationImpossible;
use App\Models\Adhesion;
use App\Models\Saison;
use App\Services\GenerateurAttestation;
use App\Services\RenduAttestation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttestationController extends Controller
{
    public function generer(Adhesion $adhesion, GenerateurAttestation $generateur): StreamedResponse|RedirectResponse
    {
        try {
            return Storage::disk('data')->response($generateur->generer($adhesion));
        } catch (AttestationImpossible $refus) {
            return redirect()->route('adhesions')->with('erreur', $refus->getMessage());
        }
    }

    public function apercuFictif(RenduAttestation $rendu): Response
    {
        $saison = Saison::active();

        abort_if($saison === null, 404);

        return response($rendu->html($this->adhesionFictive($saison)));
    }

    private function adhesionFictive(Saison $saison): Adhesion
    {
        $adhesion = new Adhesion([
            'nom' => 'Dupont',
            'prenom' => 'Marie',
            'montant_encaisse' => 19,
            'date_reglement' => now()->subWeek(),
            'mode_reglement' => 'CB',
        ]);

        $adhesion->setRelation('saison', $saison);

        return $adhesion;
    }
}
