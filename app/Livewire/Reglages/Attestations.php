<?php

namespace App\Livewire\Reglages;

use App\Enums\CleReglage;
use App\Livewire\Forms\ReglagesAttestationForm;
use App\Models\Reglage;
use App\Services\DataUri;
use Livewire\Component;
use Livewire\WithFileUploads;

class Attestations extends Component
{
    use WithFileUploads;

    public ReglagesAttestationForm $form;

    public ?string $message = null;

    public function mount(): void
    {
        $this->form->charger();
    }

    public function enregistrer(): void
    {
        $this->form->enregistrer();

        $this->message = 'Réglages des attestations enregistrés.';
    }

    public function render()
    {
        return view('livewire.reglages.attestations', [
            'signatureActuelle' => DataUri::depuisLeDisqueData(Reglage::valeur(CleReglage::AttestationSignature)),
            'logoActuel' => DataUri::depuisLeDisqueData(Reglage::valeur(CleReglage::AttestationLogo)),
        ]);
    }
}
