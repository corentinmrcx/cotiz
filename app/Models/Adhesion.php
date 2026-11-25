<?php

namespace App\Models;

use App\Enums\StatutAdhesion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Adhesion extends Model
{
    protected $fillable = [
        'saison_id',
        'numero',
        'nom',
        'prenom',
        'nb_adultes',
        'nb_enfants_famille',
        'nb_enfants_seuls',
        'cotisation_calculee',
        'montant_encaisse',
        'mode_reglement',
        'date_reglement',
        'statut',
        'date_envoi',
        'erreur_envoi',
        'chemin_pdf',
        'chemin_png',
        'chemin_attestation',
        'date_envoi_attestation',
    ];

    protected function casts(): array
    {
        return [
            'nb_adultes' => 'integer',
            'nb_enfants_famille' => 'integer',
            'nb_enfants_seuls' => 'integer',
            'cotisation_calculee' => 'decimal:2',
            'montant_encaisse' => 'decimal:2',
            'date_reglement' => 'date',
            'date_envoi' => 'datetime',
            'date_envoi_attestation' => 'datetime',
            'statut' => StatutAdhesion::class,
        ];
    }

    public function saison(): BelongsTo
    {
        return $this->belongsTo(Saison::class);
    }

    public function destinataires(): HasMany
    {
        return $this->hasMany(Destinataire::class);
    }

    public function nomComplet(): string
    {
        return trim(mb_strtoupper($this->nom).' '.($this->prenom ?? ''));
    }

    public function prenomNom(): string
    {
        return trim(($this->prenom ?? '').' '.mb_strtoupper($this->nom));
    }

    public function libelleModeReglement(): string
    {
        return match ($this->mode_reglement) {
            'CB' => 'Carte bancaire',
            default => (string) $this->mode_reglement,
        };
    }

    public function nbEnfants(): int
    {
        return $this->nb_enfants_famille + $this->nb_enfants_seuls;
    }

    public function emailsDestinataires(): array
    {
        return $this->destinataires->pluck('email')->all();
    }

    /** @return list<string> */
    public function manquesPourAttestation(): array
    {
        $manques = [];

        if ($this->statut !== StatutAdhesion::Envoye) {
            $manques[] = 'la carte d\'adhérent doit d\'abord avoir été envoyée';
        }

        if ($this->montant_encaisse === null || (float) $this->montant_encaisse <= 0) {
            $manques[] = 'le montant encaissé n\'est pas renseigné';
        }

        if ($this->date_reglement === null) {
            $manques[] = 'la date de règlement n\'est pas renseignée';
        }

        if (blank($this->mode_reglement)) {
            $manques[] = 'le mode de règlement n\'est pas renseigné';
        }

        return $manques;
    }
}
