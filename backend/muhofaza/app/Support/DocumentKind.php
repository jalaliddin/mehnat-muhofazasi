<?php

namespace App\Support;

/**
 * Hujjat turi: sertifikat yoki guvohnoma. Turga bog'liq matnlar shu yerda.
 */
class DocumentKind
{
    public const CERTIFICATE = 'certificate';

    public const GUVOHNOMA = 'guvohnoma';

    public const ALL = [self::CERTIFICATE, self::GUVOHNOMA];

    /** Kichik harfli ot: `sertifikat` | `guvohnoma`. */
    public static function noun(string $kind): string
    {
        return $kind === self::GUVOHNOMA ? 'guvohnoma' : 'sertifikat';
    }

    /** Shablondagi `:noun` (kichik) va `:Noun` (bosh harfli) ni almashtiradi. */
    public static function message(string $kind, string $template): string
    {
        $noun = self::noun($kind);

        return str_replace([':Noun', ':noun'], [mb_convert_case($noun, MB_CASE_TITLE), $noun], $template);
    }

    /** Fayl nomi prefiksi: `sertifikat`/`sertifikatlar`/`guvohnoma`/`guvohnomalar`. */
    public static function filePrefix(string $kind, bool $plural = false): string
    {
        return self::noun($kind).($plural ? 'lar' : '');
    }
}
