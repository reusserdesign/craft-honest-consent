<?php

namespace reusser\honestconsent\helpers;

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

        $close = self::closingBodyOffset($html);
        if ($close === false) {
            return $html;
        }

        return substr($html, 0, $close) . $bodyHtml . substr($html, $close);
    }

    /**
     * The page's real </body>: the last one that isn't inside a comment.
     * Earlier ones can belong to embedded documents (an iframe srcdoc, a
     * script string), and a trailing one can sit in a comment.
     */
    private static function closingBodyOffset(string $html): int|false
    {
        // One forward pass, no copies: step over comments, remember the last
        // </body> seen outside them.
        $last = false;
        $at = 0;

        while (($close = stripos($html, '</body>', $at)) !== false) {
            $commentOpen = strpos($html, '<!--', $at);

            if ($commentOpen !== false && $commentOpen < $close) {
                $commentClose = strpos($html, '-->', $commentOpen + 4);

                if ($commentClose === false) {
                    break;
                }

                $at = $commentClose + 3;
                continue;
            }

            $last = $close;
            $at = $close + 7;
        }

        return $last;
    }
}
