<?php

namespace App\Livewire\Forms;

use App\Enums\CleReglage;
use App\Models\Reglage;
use App\Services\NettoyeurHtmlMail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class ReglagesAttestationForm extends Form
{
    public string $signataire_nom = '';

    public string $signataire_qualite = '';

    public string $lieu = '';

    public string $mail_objet = '';

    public string $mail_corps = '';

    public ?TemporaryUploadedFile $signature = null;

    public ?TemporaryUploadedFile $logo = null;

    public function rules(): array
    {
        return [
            'signataire_nom' => ['required', 'string', 'max:100'],
            'signataire_qualite' => ['required', 'string', 'max:100'],
            'lieu' => ['required', 'string', 'max:100'],
            'mail_objet' => ['required', 'string', 'max:200'],
            'mail_corps' => ['required', 'string'],
            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'signataire_nom' => 'nom du signataire',
            'signataire_qualite' => 'qualité du signataire',
            'lieu' => 'lieu de signature',
            'mail_objet' => 'objet du mail',
            'mail_corps' => 'corps du mail',
            'signature' => 'signature et cachet',
            'logo' => 'logo',
        ];
    }

    public function charger(): void
    {
        $this->signataire_nom = Reglage::valeur(CleReglage::AttestationSignataireNom, '');
        $this->signataire_qualite = Reglage::valeur(CleReglage::AttestationSignataireQualite, '');
        $this->lieu = Reglage::valeur(CleReglage::AttestationLieu, '');
        $this->mail_objet = Reglage::valeur(CleReglage::AttestationMailObjet, '');
        $this->mail_corps = Reglage::valeur(CleReglage::AttestationMailCorps, '');
        $this->signature = null;
        $this->logo = null;
    }

    public function enregistrer(): void
    {
        $this->validate();

        Reglage::definir(CleReglage::AttestationSignataireNom, trim($this->signataire_nom));
        Reglage::definir(CleReglage::AttestationSignataireQualite, trim($this->signataire_qualite));
        Reglage::definir(CleReglage::AttestationLieu, trim($this->lieu));
        Reglage::definir(CleReglage::AttestationMailObjet, $this->mail_objet);
        Reglage::definir(CleReglage::AttestationMailCorps, NettoyeurHtmlMail::nettoyer($this->mail_corps));
        $this->remplacerVisuel(CleReglage::AttestationSignature, $this->signature, 'attestation-signature');
        $this->remplacerVisuel(CleReglage::AttestationLogo, $this->logo, 'attestation-logo');

        $this->charger();
    }

    private function remplacerVisuel(CleReglage $cle, ?TemporaryUploadedFile $fichier, string $nomSansExtension): void
    {
        if ($fichier === null) {
            return;
        }

        $ancien = Reglage::valeur($cle);
        $nouveau = $fichier->storeAs('visuels', $nomSansExtension.'.'.strtolower($fichier->getClientOriginalExtension()), 'data');

        if ($ancien !== null && $ancien !== $nouveau) {
            Storage::disk('data')->delete($ancien);
        }

        Reglage::definir($cle, $nouveau);
    }
}
