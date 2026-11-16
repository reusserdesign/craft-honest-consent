<?php

namespace reusser\honestconsent\tests;

use PHPUnit\Framework\TestCase;
use reusser\honestconsent\helpers\TrackingDetector;

class TrackingDetectorTest extends TestCase
{
    public function testConfigOverrideWins(): void
    {
        $this->assertTrue(TrackingDetector::isActive(true, null, '', ''));
        $this->assertFalse(TrackingDetector::isActive(false, ['googleTagManager'], 'GTM-ABC', ''));
    }

    public function testUsesSeomaticScriptsWhenSeomaticIsInstalled(): void
    {
        $this->assertTrue(TrackingDetector::isActive(null, ['googleTagManager'], '', ''));
        // SEOmatic installed but nothing enabled: plugin ID fallback is ignored so tags never double-fire.
        $this->assertFalse(TrackingDetector::isActive(null, [], 'GTM-ABC', ''));
    }

    public function testFallsBackToPluginIdsWithoutSeomatic(): void
    {
        $this->assertTrue(TrackingDetector::isActive(null, null, 'GTM-ABC123', ''));
        $this->assertTrue(TrackingDetector::isActive(null, null, '', 'G-ABC123'));
        $this->assertFalse(TrackingDetector::isActive(null, null, '', ''));
    }

    public function testRejectsMalformedIds(): void
    {
        $this->assertNull(TrackingDetector::validGtmId('GTM-ABC"</script>'));
        $this->assertNull(TrackingDetector::validGa4Id('UA-123'));
        $this->assertSame('GTM-ABC123', TrackingDetector::validGtmId(' GTM-ABC123 '));
    }
}
