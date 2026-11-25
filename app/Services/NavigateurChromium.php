<?php

namespace App\Services;

use Spatie\Browsershot\Browsershot;

class NavigateurChromium
{
    public static function charger(string $html): Browsershot
    {
        return Browsershot::html($html)
            ->setChromePath(config('cotiz.chrome_path'))
            ->noSandbox()
            ->timeout(60);
    }
}
