<?php

namespace Tests\Feature;

use App\Models\Adhesion;
use App\Models\Saison;
use App\Services\RenduCarte;
use Database\Seeders\ReglageSeeder;
use Database\Seeders\SaisonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenduCarteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SaisonSeeder::class, ReglageSeeder::class]);
    }

    public function test_le_bandeau_affiche_le_nom_en_majuscules_sans_le_prenom(): void
    {
        $adhesion = Adhesion::query()->create([
            'saison_id' => Saison::active()->id,
            'numero' => '2526-001',
            'nom' => 'Lefèvre / Martin',
            'prenom' => 'Éléonore',
            'nb_adultes' => 2,
            'nb_enfants_famille' => 0,
            'nb_enfants_seuls' => 0,
            'cotisation_calculee' => 16,
        ]);

        $html = app(RenduCarte::class)->html($adhesion);

        $this->assertStringContainsString('<p class="nom">LEFÈVRE / MARTIN</p>', $html);
        $this->assertStringContainsString('— LEFÈVRE / MARTIN Éléonore</title>', $html);
    }
}
