<?php

namespace Tests\Unit;

use App\Services\MontantEnLettres;
use PHPUnit\Framework\TestCase;

class MontantEnLettresTest extends TestCase
{
    public function test_un_montant_entier_est_ecrit_en_euros(): void
    {
        $this->assertSame('cent vingt euros', MontantEnLettres::euros(120));
        $this->assertSame('dix-neuf euros', MontantEnLettres::euros('19.00'));
    }

    public function test_un_euro_reste_au_singulier(): void
    {
        $this->assertSame('un euro', MontantEnLettres::euros(1));
    }

    public function test_les_centimes_sont_ajoutes_quand_ils_existent(): void
    {
        $this->assertSame('dix-neuf euros et cinquante centimes', MontantEnLettres::euros('19.50'));
        $this->assertSame('cinquante centimes', MontantEnLettres::euros(0.5));
    }
}
