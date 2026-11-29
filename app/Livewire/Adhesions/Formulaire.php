<?php

namespace App\Livewire\Adhesions;

use App\Enums\NiveauVerdict;
use App\Livewire\Forms\AdhesionForm;
use App\Models\Adhesion;
use App\Models\Saison;
use App\Services\EnregistreurAdhesion;
use App\Services\ValidateurImport;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class Formulaire extends Component
{
    public AdhesionForm $form;

    public ?Adhesion $adhesion = null;

    public function mount(?Adhesion $adhesion = null): void
    {
        if ($adhesion?->exists) {
            $this->adhesion = $adhesion;
            $this->form->charger($adhesion);
        }
    }

    public function enregistrer(EnregistreurAdhesion $enregistreur, ValidateurImport $validateur)
    {
        $ligne = $this->form->versLigne();
        $saison = $this->adhesion?->saison ?? Saison::active();
        $verdict = $validateur->valider($ligne, $saison);

        if ($verdict->niveau === NiveauVerdict::Rejet) {
            $this->addError('form.emails', implode(' ', $verdict->motifs));

            return null;
        }

        $payeuse = $this->form->reglee_par_adhesion_id;

        if ($payeuse !== null && ! $this->payeusesPossibles()->contains('id', $payeuse)) {
            $this->addError('form.reglee_par_adhesion_id', 'Cette adhésion ne peut pas être désignée comme payeuse.');

            return null;
        }

        $adhesion = $this->adhesion === null
            ? $enregistreur->creer($ligne, $saison)
            : $enregistreur->modifier($this->adhesion, $ligne);

        $adhesion->update(['reglee_par_adhesion_id' => $this->reglePossible() ? $payeuse : null]);

        session()->flash('message', $this->adhesion === null ? 'Adhésion créée.' : 'Adhésion modifiée.');

        return $this->redirectRoute('adhesions');
    }

    /**
     * Les adhésions qui peuvent avoir réglé celle-ci : même saison, pas elle-même,
     * et pas déjà réglées par une troisième — une chaîne de paiements n'aurait
     * pas de sens sur une attestation.
     *
     * @return Collection<int, Adhesion>
     */
    public function payeusesPossibles(): Collection
    {
        $saison = $this->adhesion?->saison ?? Saison::active();

        if ($saison === null || ! $this->reglePossible()) {
            return new Collection;
        }

        return Adhesion::query()
            ->where('saison_id', $saison->id)
            ->when($this->adhesion, fn ($requete) => $requete->whereKeyNot($this->adhesion->id))
            ->whereNull('reglee_par_adhesion_id')
            ->orderBy('numero')
            ->get();
    }

    /**
     * Une adhésion qui règle déjà pour d'autres ne peut pas être elle-même réglée
     * par une autre : son attestation couvre déjà un groupe.
     */
    public function reglePossible(): bool
    {
        return $this->adhesion === null || ! $this->adhesion->adhesionsReglees()->exists();
    }

    public function render()
    {
        return view('livewire.adhesions.formulaire', [
            'payeusesPossibles' => $this->payeusesPossibles(),
            'adhesionsReglees' => $this->adhesion?->adhesionsReglees()->orderBy('numero')->get() ?? new Collection,
        ]);
    }
}
