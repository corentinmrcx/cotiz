<section class="carte">
    <h2>Attestations de paiement</h2>

    <p class="aide">Une attestation n'est possible que pour une adhésion dont la carte a été envoyée et dont le montant, la date et le mode de règlement sont renseignés.</p>

    <form wire:submit="enregistrer" class="formulaire">
        <fieldset>
            <legend>Signataire</legend>
            <div class="grille-3">
                <label>Nom affiché
                    <input type="text" wire:model="form.signataire_nom" placeholder="Prénom Nom">
                    @error('form.signataire_nom') <span class="champ-erreur">{{ $message }}</span> @enderror
                </label>
                <label>Qualité
                    <input type="text" wire:model="form.signataire_qualite">
                    @error('form.signataire_qualite') <span class="champ-erreur">{{ $message }}</span> @enderror
                </label>
                <label>Fait à
                    <input type="text" wire:model="form.lieu">
                    @error('form.lieu') <span class="champ-erreur">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="grille-2">
                <label>Signature et cachet (PNG ou JPG)
                    @if ($signatureActuelle)
                        <span class="apercu-visuel"><img src="{{ $signatureActuelle }}" alt="Signature actuelle"></span>
                    @endif
                    <input type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg" wire:model="form.signature">
                    @error('form.signature') <span class="champ-erreur">{{ $message }}</span> @enderror
                    <span wire:loading wire:target="form.signature">Téléversement…</span>
                </label>
                <label>Logo du document (couleur, sur fond blanc)
                    @if ($logoActuel)
                        <span class="apercu-visuel"><img src="{{ $logoActuel }}" alt="Logo actuel"></span>
                    @endif
                    <input type="file" accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml" wire:model="form.logo">
                    @error('form.logo') <span class="champ-erreur">{{ $message }}</span> @enderror
                    <span wire:loading wire:target="form.logo">Téléversement…</span>
                </label>
            </div>
            <p class="aide"><a href="{{ route('attestations.apercu') }}" target="_blank">Aperçu sur données fictives</a></p>
        </fieldset>

        <fieldset>
            <legend>Mail d'envoi de l'attestation</legend>
            <label>Objet
                <input type="text" wire:model="form.mail_objet">
                @error('form.mail_objet') <span class="champ-erreur">{{ $message }}</span> @enderror
            </label>
            <label for="attestation-corps-zone">Corps</label>
            <x-editeur-riche identifiant="attestation-corps" modele="form.mail_corps" :contenu="$form->mail_corps" />
            @error('form.mail_corps') <span class="champ-erreur">{{ $message }}</span> @enderror
            <p class="aide">
                Variables disponibles :
                @foreach (\App\Services\ComposeurMail::VARIABLES as $variable)
                    <code>{{ '{'.'{'.$variable.'}'.'}' }}</code>
                @endforeach
            </p>
        </fieldset>

        <div class="actions">
            <button type="submit" class="bouton">Enregistrer les réglages des attestations</button>
            @if ($this->message)
                <span class="confirmation">{{ $this->message }}</span>
            @endif
        </div>
    </form>
</section>
