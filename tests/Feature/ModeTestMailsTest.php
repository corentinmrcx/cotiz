<?php

namespace Tests\Feature;

use App\Services\ModeTestMails;
use Database\Seeders\ReglageSeeder;
use Database\Seeders\SaisonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ModeTestMailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SaisonSeeder::class, ReglageSeeder::class]);
    }

    public function test_sans_mode_test_le_mail_part_tel_quel(): void
    {
        config(['mail.redirection_test' => null, 'mail.envoi_actif' => true]);
        $message = $this->message();

        $this->assertNotFalse(Event::until(new MessageSending($message)));
        $this->assertSame(['marie@exemple.org'], $this->adresses($message->getTo()));
        $this->assertSame(['contact@exemple.org'], $this->adresses($message->getBcc()));
        $this->assertSame('Votre carte d\'adhérent', $message->getSubject());
        $this->assertNull(ModeTestMails::avertissement());
    }

    public function test_la_redirection_remplace_tous_les_destinataires_et_annonce_les_adresses_d_origine(): void
    {
        config(['mail.redirection_test' => 'test@exemple.org', 'mail.envoi_actif' => true]);
        $message = $this->message();

        $this->assertNotFalse(Event::until(new MessageSending($message)));
        $this->assertSame(['test@exemple.org'], $this->adresses($message->getTo()));
        $this->assertSame([], $message->getCc());
        $this->assertSame([], $message->getBcc());
        $this->assertSame(
            '[test → marie@exemple.org, jean@exemple.org, contact@exemple.org] Votre carte d\'adhérent',
            $message->getSubject(),
        );
        $this->assertStringContainsString('test@exemple.org', (string) ModeTestMails::avertissement());
    }

    public function test_l_envoi_inactif_bloque_le_mail(): void
    {
        config(['mail.redirection_test' => 'test@exemple.org', 'mail.envoi_actif' => false]);
        $message = $this->message();

        $this->assertFalse(Event::until(new MessageSending($message)));
        $this->assertSame(['marie@exemple.org'], $this->adresses($message->getTo()));
        $this->assertStringContainsString('aucun mail', (string) ModeTestMails::avertissement());
    }

    public function test_le_bandeau_signale_le_mode_test_sur_les_ecrans(): void
    {
        config(['mail.redirection_test' => null, 'mail.envoi_actif' => true]);
        $this->get('/adhesions')->assertDontSee('Mode test');

        config(['mail.redirection_test' => 'test@exemple.org']);
        $this->get('/adhesions')->assertSee('redirigés vers test@exemple.org');

        config(['mail.redirection_test' => null, 'mail.envoi_actif' => false]);
        $this->get('/adhesions')->assertSee('aucun mail ne sort');
    }

    private function message(): Email
    {
        return (new Email)
            ->from('contact@exemple.org')
            ->to('marie@exemple.org')
            ->cc('jean@exemple.org')
            ->bcc('contact@exemple.org')
            ->subject('Votre carte d\'adhérent')
            ->text('Bonjour Marie');
    }

    /**
     * @param  array<int, Address>  $adresses
     * @return list<string>
     */
    private function adresses(array $adresses): array
    {
        return array_map(fn (Address $adresse) => $adresse->getAddress(), $adresses);
    }
}
