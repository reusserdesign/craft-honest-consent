<?php

namespace reusser\honestconsent\tests;

use PHPUnit\Framework\TestCase;
use reusser\honestconsent\helpers\PageInjector;

class PageInjectorTest extends TestCase
{
    public function testPutsHeadScriptFirstInHeadAndBannerBeforeBodyClose(): void
    {
        $html = '<html><head lang="en"><script src="gtm.js"></script></head><body><p>Hi</p></body></html>';
        $out = PageInjector::inject($html, '<script>defaults</script>', '<div id="cc"></div>');

        $this->assertSame(
            '<html><head lang="en"><script>defaults</script><script src="gtm.js"></script></head><body><p>Hi</p><div id="cc"></div></body></html>',
            $out,
        );
    }

    public function testLeavesNonHtmlResponsesAlone(): void
    {
        $this->assertSame('{"json":true}', PageInjector::inject('{"json":true}', '<script>x</script>', '<div></div>'));
    }

    public function testIgnoresHeaderElementsThatStartWithHead(): void
    {
        $html = '<html><head></head><body><header>x</header></body></html>';
        $out = PageInjector::inject($html, 'H', 'B');
        $this->assertSame('<html><head>H</head><body><header>x</header>B</body></html>', $out);
    }

    public function testInjectsOnlyOnce(): void
    {
        $html = '<head></head><body></body><!-- </body> -->';
        $out = PageInjector::inject($html, 'H', 'B');
        $this->assertSame(1, substr_count($out, 'B'));
        $this->assertStringContainsString('<body>B</body>', $out);
    }

    public function testSkipsBodyCloseInsideAnIframeSrcdoc(): void
    {
        $html = '<html><head></head><body><iframe srcdoc="<!doctype html><html><body><p>reviews</p></body></html>"></iframe><footer>f</footer></body></html>';
        $out = PageInjector::inject($html, 'H', 'B');

        $this->assertStringEndsWith('<footer>f</footer>B</body></html>', $out);
        $this->assertSame(1, substr_count($out, 'B'));
    }

    public function testSkipsBodyCloseInsideAScriptString(): void
    {
        $html = '<html><head></head><body><script>var t = "</body>";</script><p>x</p></body></html>';
        $out = PageInjector::inject($html, 'H', 'B');

        $this->assertStringEndsWith('<p>x</p>B</body></html>', $out);
    }
}
