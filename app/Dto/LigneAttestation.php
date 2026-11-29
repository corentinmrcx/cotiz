<?php

namespace App\Dto;

/**
 * Une adhésion couverte par une attestation : l'attestation d'un payeur qui a
 * réglé pour plusieurs personnes en compte autant que d'adhésions couvertes.
 */
final readonly class LigneAttestation
{
    public function __construct(
        public string $adherent,
        public string $montant,
        public string $dateReglement,
        public string $modeReglement,
    ) {}
}
