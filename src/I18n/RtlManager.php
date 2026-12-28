<?php

declare(strict_types=1);

namespace Xtf\I18n;

/**
 * Detects right-to-left (RTL) languages for theme layout direction.
 *
 * When no language code is provided, attempts to detect the current
 * XOOPS language from the _LANGCODE constant or xoopsConfig global.
 */
final class RtlManager
{
    /** @var list<string> ISO 639 codes for RTL languages */
    private const RTL_LANGUAGES = [
        'ar',
        'he',
        'fa',
        'ur',
        'yi',
        'arc',
        'ckb',
        'dv',
        'ku',
        'ps',
        'sd',
        'ug',
    ];

    /**
     * Check whether the given (or detected) language is RTL.
     *
     * @param string|null $langCode ISO 639 language code, or null to auto-detect
     */
    public function isRtl(?string $langCode = null): bool
    {
        $code = $langCode ?? $this->detectLanguageCode();
        $normalized = $this->normalize($code);

        return in_array($normalized, self::RTL_LANGUAGES, true);
    }

    /**
     * Normalize a language code: lowercase, strip region suffix.
     *
     * Handles formats like 'AR', 'ar_SA', 'ar-SA', 'ckb-IQ'.
     * Returns the base language subtag (2 or 3 characters).
     */
    private function normalize(string $code): string
    {
        $code = strtolower(trim($code));

        // Split on underscore or dash to get the base language subtag
        $parts = preg_split('/[_\-]/', $code, 2);

        return $parts[0] ?? $code;
    }

    /**
     * Auto-detect the current language code from XOOPS environment.
     *
     * Priority:
     * 1. _LANGCODE constant (set by XOOPS language system)
     * 2. $GLOBALS['xoopsConfig']['language'] (runtime config)
     * 3. 'en' (safe default)
     */
    private function detectLanguageCode(): string
    {
        if (defined('_LANGCODE')) {
            $langCode = constant('_LANGCODE');

            if (is_string($langCode)) {
                return $langCode;
            }
        }

        if (isset($GLOBALS['xoopsConfig']) && is_array($GLOBALS['xoopsConfig'])) {
            $config = $GLOBALS['xoopsConfig'];

            if (isset($config['language']) && is_string($config['language'])) {
                return $config['language'];
            }
        }

        return 'en';
    }
}
