<?php

namespace App\Services;

use App\Models\Adhesion;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class GenerateurCarte
{
    private const PIXELS_PAR_MILLIMETRE = 96 / 25.4;

    public function __construct(private RenduCarte $rendu) {}

    public function generer(Adhesion $adhesion): void
    {
        $html = $this->rendu->html($adhesion);
        $base = $this->cheminSansExtension($adhesion);

        if (! $this->disque()->exists(dirname($base))) {
            $this->disque()->makeDirectory(dirname($base));
        }

        NavigateurChromium::charger($html)
            ->paperSize($this->enMillimetres(config('cotiz.carte.largeur')), $this->enMillimetres(config('cotiz.carte.hauteur')))
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->save($this->disque()->path($base.'.pdf'));

        NavigateurChromium::charger($html)
            ->windowSize(config('cotiz.carte.largeur'), config('cotiz.carte.hauteur') * 2 + config('cotiz.carte.espacement_faces'))
            ->deviceScaleFactor(config('cotiz.carte.facteur_echelle'))
            ->fullPage()
            ->save($this->disque()->path($base.'.png'));

        $adhesion->update([
            'chemin_pdf' => $base.'.pdf',
            'chemin_png' => $base.'.png',
        ]);
    }

    public function nomFichier(Adhesion $adhesion): string
    {
        return NormalisateurNomFichier::documentDAdhesion('CarteAdherent', $adhesion);
    }

    private function cheminSansExtension(Adhesion $adhesion): string
    {
        return 'cartes/'.$adhesion->saison->libelle.'/'.$this->nomFichier($adhesion);
    }

    private function enMillimetres(int $pixels): float
    {
        return $pixels / self::PIXELS_PAR_MILLIMETRE;
    }

    private function disque(): Filesystem
    {
        return Storage::disk('data');
    }
}
