<div>
    <div class="entete-page">
        <h1>Adhésions</h1>
        @if ($saison)
            <details class="menu-actions">
                <summary title="Actions">⋯</summary>
                <div class="menu-actions-liste">
                    <a href="{{ route('import') }}">Importer un classeur</a>
                    <a href="{{ route('adhesions.nouvelle') }}">Ajouter une adhésion</a>
                    <button type="button" wire:click="demarrerGenerationTest" @disabled($traitement)>Générer les cartes en test</button>
                    <button type="button" wire:click="demarrerEnvoi" wire:confirm="Envoyer les cartes par mail à toutes les adhésions non envoyées ?" @disabled($traitement)>Envoyer les cartes</button>
                </div>
            </details>
        @endif
    </div>

    @if ($message)
        <p class="message succes">{{ $message }}</p>
    @endif
    @if ($erreur)
        <p class="message erreur">{{ $erreur }}</p>
    @endif

    @if (! $saison)
        <p class="message erreur">Aucune saison active. Créez-en une dans les Réglages.</p>
    @else
        @if ($traitement)
            <section class="carte" wire:poll.{{ $traitement === \App\Livewire\Adhesions\Liste::ENVOI ? $delaiSecondes.'s' : '500ms' }}="traiterSuivante">
                <h2>{{ $traitement === \App\Livewire\Adhesions\Liste::ENVOI ? 'Envoi des cartes' : 'Génération des cartes en test' }}</h2>
                <div class="progression"><div class="progression-barre" style="width: {{ $nbTotal ? round(100 * $nbTraitees / $nbTotal) : 0 }}%"></div></div>
                <p>{{ $nbTraitees }} / {{ $nbTotal }} — ne fermez pas cette page.</p>
                <button type="button" class="bouton secondaire" wire:click="interrompre">Interrompre</button>
            </section>
        @endif

        <section class="carte">
            <div class="barre-outils">
                <div><strong>{{ $saison->libelle }}</strong> — {{ $adhesions->count() }} adhésion(s)</div>
                <label class="filtre">Statut
                    <select wire:model.live="statut">
                        <option value="">Tous</option>
                        @foreach ($statuts as $statutPossible)
                            <option value="{{ $statutPossible->value }}">{{ $statutPossible->libelle() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <table class="tableau">
                <thead>
                    <tr><th>N°</th><th>Adhérent</th><th>Effectifs</th><th>Cotisation</th><th>Destinataires</th><th>Statut</th><th>Carte</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($adhesions as $adhesion)
                        <tr>
                            <td>{{ $adhesion->numero }}</td>
                            <td class="nowrap">
                                {{ $adhesion->nomComplet() }}
                                @if ($adhesion->estRegleeParUneAutre())
                                    <small class="aide-ligne aide-ligne-souple">Réglée par {{ $adhesion->regleePar->numero }}</small>
                                @elseif ($adhesion->adhesionsReglees->isNotEmpty())
                                    <small class="aide-ligne aide-ligne-souple">Règle aussi {{ $adhesion->adhesionsReglees->pluck('numero')->implode(', ') }}</small>
                                @endif
                            </td>
                            <td class="nowrap">{{ $adhesion->nb_adultes }} ad. / {{ $adhesion->nbEnfants() }} enf.</td>
                            <td>{{ \App\Services\FormateurMontant::euros($adhesion->cotisation_calculee) }} €</td>
                            <td>{{ implode(', ', $adhesion->emailsDestinataires()) }}</td>
                            <td class="nowrap">
                                <x-statut :statut="$adhesion->statut" :titre="$adhesion->erreur_envoi" />
                                @if ($adhesion->date_envoi)
                                    <small class="aide-ligne">{{ $adhesion->date_envoi->format('d/m/Y H:i') }}</small>
                                @endif
                                @if ($adhesion->date_envoi_attestation)
                                    <small class="aide-ligne aide-ligne-souple">Attestation envoyée le {{ $adhesion->date_envoi_attestation->format('d/m/Y H:i') }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($adhesion->chemin_pdf)
                                    <a href="{{ route('cartes.fichier', [$adhesion, 'pdf']) }}" target="_blank">PDF</a>
                                    · <a href="{{ route('cartes.fichier', [$adhesion, 'png']) }}" target="_blank">PNG</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="actions-ligne">
                                <details class="menu-actions">
                                    <summary title="Actions">⋯</summary>
                                    <div class="menu-actions-liste">
                                        <button type="button" wire:click="renvoyer({{ $adhesion->id }})" wire:confirm="Envoyer la carte {{ $adhesion->numero }} par mail ?" @disabled($traitement)>{{ $adhesion->statut === \App\Enums\StatutAdhesion::AEnvoyer ? 'Envoyer' : 'Renvoyer' }}</button>
                                        @php($manquesAttestation = $adhesion->manquesPourAttestation())
                                        @if ($adhesion->estRegleeParUneAutre())
                                            <button type="button" disabled title="L'attestation de paiement est émise au nom de la personne qui a réglé.">Réglée par {{ $adhesion->regleePar->nomComplet() }}</button>
                                        @elseif ($manquesAttestation === [])
                                            <a href="{{ route('attestations.generer', $adhesion) }}" target="_blank">Aperçu de l'attestation</a>
                                            <button type="button" wire:click="envoyerAttestation({{ $adhesion->id }})" wire:confirm="Envoyer l'attestation de paiement {{ $adhesion->numero }}{{ $adhesion->adhesionsReglees->isEmpty() ? '' : ' (couvrant aussi '.$adhesion->adhesionsReglees->pluck('numero')->implode(', ').')' }} par mail à {{ implode(', ', $adhesion->emailsDestinataires()) }} ?" @disabled($traitement)>{{ $adhesion->date_envoi_attestation ? 'Renvoyer l\'attestation' : 'Envoyer l\'attestation' }}</button>
                                        @else
                                            <button type="button" disabled title="{{ ucfirst(implode(' ; ', $manquesAttestation)) }}">Attestation indisponible</button>
                                        @endif
                                        <a href="{{ route('adhesions.modifier', $adhesion) }}">Modifier</a>
                                        <button type="button" class="danger" wire:click="supprimer({{ $adhesion->id }})" wire:confirm="Supprimer l'adhésion {{ $adhesion->numero }} ?">Supprimer</button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Aucune adhésion.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif
</div>
