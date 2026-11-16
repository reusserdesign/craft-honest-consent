<?php

namespace reusser\honestconsent\tests;

use PHPUnit\Framework\TestCase;
use reusser\honestconsent\models\Settings;

class BannerCopyTest extends TestCase
{
    public function testSiteCopyOverridesDefaultsAndBlankFieldsFallBack(): void
    {
        $settings = new Settings();
        $settings->sites = ['es' => ['heading' => 'Usamos cookies', 'acceptLabel' => '']];

        $copy = $settings->copyFor('es');
        $this->assertSame('Usamos cookies', $copy['heading']);
        $this->assertSame('Accept all', $copy['acceptLabel']);
        $this->assertSame('/privacy-policy', $copy['privacyUrl']);

        $this->assertSame('We use cookies', $settings->copyFor('missing')['heading']);
    }
}
