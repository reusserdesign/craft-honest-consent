<?php

namespace reusser\honestconsent\models;

use craft\base\Model;

class Settings extends Model
{
    /** Force the banner on/off regardless of detection. Null = auto. Set in config/honest-consent.php. */
    public ?bool $enabled = null;

    /** Output the bundled CSS. Turn off to style the banner entirely from the site's own CSS. */
    public bool $includeCss = true;

    /** Fallback tag IDs, used (and injected) only when SEOmatic isn't installed. */
    public string $gtmId = '';
    public string $ga4Id = '';

    /** Per-site copy keyed by site handle; blank fields fall back to DEFAULT_COPY. */
    public array $sites = [];

    public const DEFAULT_COPY = [
        'heading' => 'We use cookies',
        'body' => 'Necessary cookies keep the site working. With your OK we also use analytics cookies to see how the site is used and marketing cookies to measure ads.',
        'acceptLabel' => 'Accept all',
        'rejectLabel' => 'Reject non-essential',
        'customizeLabel' => 'Customize',
        'saveLabel' => 'Save choices',
        'privacyLabel' => 'Privacy Policy',
        'privacyUrl' => '/privacy-policy',
    ];

    /** @return array<string, string> */
    public function copyFor(string $siteHandle): array
    {
        $site = array_filter($this->sites[$siteHandle] ?? [], fn($v) => is_string($v) && trim($v) !== '');

        return array_merge(self::DEFAULT_COPY, array_intersect_key($site, self::DEFAULT_COPY));
    }
}
