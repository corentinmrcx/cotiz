<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class DataUri
{
    public static function depuisLeDisqueData(?string $chemin): ?string
    {
        if ($chemin === null || ! Storage::disk('data')->exists($chemin)) {
            return null;
        }

        return self::depuisLeContenu(Storage::disk('data')->mimeType($chemin), Storage::disk('data')->get($chemin));
    }

    public static function depuisLeContenu(string $mime, string $contenu): string
    {
        return 'data:'.$mime.';base64,'.base64_encode($contenu);
    }

    public static function policeMontserrat(): string
    {
        return self::depuisLeContenu('font/ttf', file_get_contents(public_path('fonts/Montserrat-Variable.ttf')));
    }
}
