<?php

namespace App\Services;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class ModeTestMails
{
    public static function adresseDeTest(): ?string
    {
        $adresse = config('mail.redirection_test');

        return filled($adresse) ? (string) $adresse : null;
    }

    public static function envoiBloque(): bool
    {
        return ! config('mail.envoi_actif');
    }

    public static function avertissement(): ?string
    {
        if (static::envoiBloque()) {
            return 'Mode test : aucun mail ne sort de cette installation (MAIL_ENVOI_ACTIF=false).';
        }

        if ($adresse = static::adresseDeTest()) {
            return 'Mode test : tous les mails sont redirigés vers '.$adresse.' (MAIL_REDIRECTION_TEST).';
        }

        return null;
    }

    /**
     * Intercepte chaque mail juste avant son départ : le transport SMTP étant
     * reconstruit à chaque envoi depuis les Réglages, c'est le seul point qui
     * attrape à coup sûr tous les destinataires, copie cachée comprise.
     */
    public function handle(MessageSending $evenement): bool
    {
        if (static::envoiBloque()) {
            Log::warning('Mode test : mail bloqué.', ['destinataires' => $this->destinataires($evenement->message)]);

            return false;
        }

        $adresse = static::adresseDeTest();

        if ($adresse === null) {
            return true;
        }

        Log::info('Mode test : mail redirigé.', [
            'destinataires' => $this->destinataires($evenement->message),
            'vers' => $adresse,
        ]);

        $this->rediriger($evenement->message, $adresse);

        return true;
    }

    private function rediriger(Email $message, string $adresse): void
    {
        $destinataires = implode(', ', $this->destinataires($message));

        $message->getHeaders()->remove('Cc');
        $message->getHeaders()->remove('Bcc');
        $message->to($adresse);
        $message->subject('[test → '.$destinataires.'] '.$message->getSubject());
    }

    /**
     * @return list<string>
     */
    private function destinataires(Email $message): array
    {
        return array_values(array_map(
            fn (Address $adresse) => $adresse->getAddress(),
            array_merge($message->getTo(), $message->getCc(), $message->getBcc()),
        ));
    }
}
