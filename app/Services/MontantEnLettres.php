<?php

namespace App\Services;

use NumberFormatter;

class MontantEnLettres
{
    public static function euros(float|string $montant): string
    {
        $centimesTotaux = (int) round((float) $montant * 100);
        $euros = intdiv($centimesTotaux, 100);
        $centimes = $centimesTotaux % 100;

        $enLettres = self::quantite($euros, 'euro', 'euros');

        if ($centimes === 0) {
            return $enLettres;
        }

        $enLettresCentimes = self::quantite($centimes, 'centime', 'centimes');

        return $euros === 0 ? $enLettresCentimes : $enLettres.' et '.$enLettresCentimes;
    }

    private static function quantite(int $nombre, string $singulier, string $pluriel): string
    {
        $unite = $nombre > 1 ? $pluriel : $singulier;

        return self::nombre($nombre).' '.$unite;
    }

    private static function nombre(int $nombre): string
    {
        return (new NumberFormatter('fr_FR', NumberFormatter::SPELLOUT))->format($nombre);
    }
}
