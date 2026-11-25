<?php

namespace App\Services;

use App\Enums\CleReglage;
use App\Models\Adhesion;
use App\Models\Reglage;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Mail;

class DestinatairesAdhesion
{
    public static function envoiPour(Adhesion $adhesion): PendingMail
    {
        $envoi = Mail::to($adhesion->emailsDestinataires());

        if (Reglage::valeur(CleReglage::CopieCacheeActive) === '1') {
            $envoi->bcc(Reglage::valeur(CleReglage::ExpediteurEmail));
        }

        return $envoi;
    }
}
