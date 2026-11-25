<?php

namespace App\Enums;

enum ModeleMail
{
    case CarteAdherent;
    case AttestationPaiement;

    public function cleObjet(): CleReglage
    {
        return match ($this) {
            self::CarteAdherent => CleReglage::MailObjet,
            self::AttestationPaiement => CleReglage::AttestationMailObjet,
        };
    }

    public function cleCorps(): CleReglage
    {
        return match ($this) {
            self::CarteAdherent => CleReglage::MailCorps,
            self::AttestationPaiement => CleReglage::AttestationMailCorps,
        };
    }
}
