# Honest Consent (Craft CMS 5)

Most consent banners show up whether or not a site tracks anything, asking visitors to make choices that change nothing. Honest Consent checks first. If SEOmatic (or the plugin's own GTM/GA4 setting) is loading a tracking script on the current environment, the banner appears. If not, it stays out of the way.

When it's active, it uses Google Consent Mode v2. Analytics and ad storage are denied by default, and visitors can accept all, reject non-essential or choose by category. Their choice is remembered for a year, and a "Cookie Settings" link lets them change it any time. The banner works with full-page caching like Blitz.

Each site can make it its own: set brand colors and fonts with CSS variables, turn off the default styles completely, edit the text per site in the Control Panel, or replace the markup with your own template.

## What "Reject non-essential" does
Saves `cookie_consent={"analytics":false,"marketing":false}` (1 year) and sends Consent Mode `denied` for `analytics_storage`, `ad_storage`, `ad_user_data`, `ad_personalization`. Denied is also the default before anyone clicks. Google tags still load in cookieless mode ("advanced" Consent Mode).

## Detection
1. `config/honest-consent.php` → `'enabled' => true|false` forces it (null/absent = auto).
2. SEOmatic installed → shown if any SEOmatic tracking script will render on this environment (enabled + ID filled). Respects SEOmatic's per-environment toggles, so it's usually hidden on local/staging.
3. No SEOmatic → shown if a GTM/GA4 ID is set in plugin settings; the plugin then loads that tag itself.

The consent defaults are injected as the first thing in `<head>`, ahead of SEOmatic's GTM. The banner is rendered server-side and hidden client-side once a choice exists, so it's safe with Blitz full-page caching.

## Customizing
- **CSS variables** — override on `#cookie-consent` or `:root`: `--cc-bg`, `--cc-text`, `--cc-accent`, `--cc-accent-text`, `--cc-radius`, `--cc-font`, `--cc-heading-font`, `--cc-max-width`, `--cc-z`.
- **Unstyled** — Settings → Honest Consent → turn off "Include default styles", then style `.cc-*` classes (or Tailwind via template override).
- **Copy** — per-site heading, body, button labels, privacy link in plugin settings. Blank = default.
- **Markup** — create `templates/_cookie-consent/banner.twig` in the site. Keep `id="cookie-consent"` and the `data-cc-*` attributes. Variables: `copy.*`.
- **Cookie Settings link** — any element with `data-cookie-settings` reopens the banner:
  `{% if craft.app.plugins.getPlugin('honest-consent').trackingActive() %}<button data-cookie-settings>Cookie Settings</button>{% endif %}`
- **JS hook** — `document.addEventListener('cookie-consent:change', e => e.detail)`.

## Dev
`composer install && vendor/bin/phpunit`
