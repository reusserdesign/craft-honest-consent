<?php

namespace reusser\honestconsent\helpers;

/**
 * Decides whether the banner has anything to control. No tracking → no banner,
 * so visitors aren't offered choices that change nothing.
 */
final class TrackingDetector
{
    /**
     * @param bool|null $override config/honest-consent.php `enabled` (null = auto)
     * @param string[]|null $seomaticScripts handles of SEOmatic scripts that will render, or null if SEOmatic isn't installed
     */
    public static function isActive(?bool $override, ?array $seomaticScripts, string $gtmId, string $ga4Id): bool
    {
        if ($override !== null) {
            return $override;
        }
        if ($seomaticScripts !== null) {
            return $seomaticScripts !== [];
        }

        return self::validGtmId($gtmId) !== null || self::validGa4Id($ga4Id) !== null;
    }

    // IDs are interpolated into inline scripts, so only the real formats get through.
    public static function validGtmId(?string $id): ?string
    {
        $id = trim((string)$id);
        return preg_match('/^GTM-[A-Z0-9]+$/i', $id) ? $id : null;
    }

    public static function validGa4Id(?string $id): ?string
    {
        $id = trim((string)$id);
        return preg_match('/^G-[A-Z0-9]+$/i', $id) ? $id : null;
    }
}
