<?php

namespace App\Enums;

enum CleReglage: string
{
    case ExpediteurNom = 'expediteur_nom';
    case ExpediteurEmail = 'expediteur_email';
    case SmtpHost = 'smtp_host';
    case SmtpPort = 'smtp_port';
    case SmtpUsername = 'smtp_username';
    case SmtpPassword = 'smtp_password';
    case SmtpEncryption = 'smtp_encryption';
    case CopieCacheeActive = 'copie_cachee_active';
    case MailObjet = 'mail_objet';
    case MailCorps = 'mail_corps';
    case AssoNom = 'asso_nom';
    case AssoEmailAffiche = 'asso_email_affiche';
    case AssoAdresse = 'asso_adresse';
    case DelaiEntreEnvois = 'delai_entre_envois';
    case AttestationSignataireNom = 'attestation_signataire_nom';
    case AttestationSignataireQualite = 'attestation_signataire_qualite';
    case AttestationLieu = 'attestation_lieu';
    case AttestationSignature = 'attestation_signature';
    case AttestationLogo = 'attestation_logo';
    case AttestationMailObjet = 'attestation_mail_objet';
    case AttestationMailCorps = 'attestation_mail_corps';

    public function estSensible(): bool
    {
        return match ($this) {
            self::SmtpPassword => true,
            default => false,
        };
    }

    public function concerneLesAttestations(): bool
    {
        return str_starts_with($this->value, 'attestation_');
    }

    /** @return list<self> */
    public static function generales(): array
    {
        return array_values(array_filter(self::cases(), fn (self $cle) => ! $cle->concerneLesAttestations()));
    }

    /** @return list<self> */
    public static function desAttestations(): array
    {
        return array_values(array_filter(self::cases(), fn (self $cle) => $cle->concerneLesAttestations()));
    }
}
