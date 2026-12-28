<?php

namespace DarkPixel\Gpsr;

use Illuminate\Support\Facades\Lang;

class Labels
{
    /**
     * Laravel does not look for "de" when the language is "de_AT".
     */
    public static function get(string $key, ?string $locale = null): string
    {
        $key = "gpsr::product-safety.{$key}";
        $locale ??= app()->getLocale();
        $language = preg_split('/[-_]/', $locale)[0] ?? $locale;

        if (! Lang::hasForLocale($key, $locale) && Lang::hasForLocale($key, $language)) {
            $locale = $language;
        }

        return (string) Lang::get($key, locale: $locale);
    }
}
