<?php

namespace App\Dto;

final readonly class DonneesAttestation
{
    /** @param list<LigneAttestation> $lignes adhésions couvertes, celle du payeur comprise */
    public function __construct(
        public string $saison,
        public string $adherent,
        public string $montant,
        public string $montantEnLettres,
        public string $dateReglement,
        public string $modeReglement,
        public array $lignes,
        public string $assoNom,
        public string $assoAdresse,
        public string $assoEmail,
        public string $signataireNom,
        public string $signataireQualite,
        public string $lieu,
        public string $dateSignature,
        public string $couleur,
        public ?string $logo,
        public ?string $signature,
    ) {}
}
