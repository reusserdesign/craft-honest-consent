<?php

namespace reusser\cookieconsent\helpers;

/**
 * Splices markup into a rendered page. The consent defaults must run before any
 * tag (SEOmatic's GTM included), so they go first inside <head>, not at POS_HEAD.
 */
final class PageInjector
{
    public static function inject(string $html, string $headHtml, string $bodyHtml): string
    {
        if (!preg_match('/<head(\s[^>]*)?>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $at = $m[0][1] + strlen($m[0][0]);
        $html = substr($html, 0, $at) . $headHtml . substr($html, $at);

        $close = strripos($html, '</body>');
        // A later </body> inside a comment would fool strripos, so prefer the first real one after <body.
        $bodyOpen = stripos($html, '<body');
        if ($bodyOpen !== false) {
            $first = stripos($html, '</body>', $bodyOpen);
            if ($first !== false) {
                $close = $first;
            }
        }
        if ($close === false) {
            return $html;
        }

        return substr($html, 0, $close) . $bodyHtml . substr($html, $close);
    }
}
