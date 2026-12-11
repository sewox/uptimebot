<?php

namespace App\Support;

final class Translations
{
    /**
     * Load the JSON translation dictionary for the given locale.
     *
     * @return array<string, string>
     */
    public static function for(string $locale): array
    {
        $path = lang_path($locale.'.json');

        if (! is_file($path)) {
            return [];
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            return [];
        }

        $translations = json_decode($contents, true);

        return is_array($translations) ? $translations : [];
    }
}
