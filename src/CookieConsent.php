<?php

namespace reusser\cookieconsent;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\events\TemplateEvent;
use craft\web\View;
use reusser\cookieconsent\helpers\PageInjector;
use reusser\cookieconsent\helpers\TrackingDetector;
use reusser\cookieconsent\models\Settings;
use yii\base\Event;

/**
 * @method Settings getSettings()
 */
class CookieConsent extends Plugin
{
    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();

        $request = Craft::$app->getRequest();
        if ($request->getIsConsoleRequest() || !$request->getIsSiteRequest() || $request->getIsActionRequest()) {
            return;
        }

        Event::on(View::class, View::EVENT_AFTER_RENDER_PAGE_TEMPLATE, function (TemplateEvent $event) {
            if (!$this->trackingActive()) {
                return;
            }
            $event->output = PageInjector::inject($event->output, $this->headHtml(), $this->bannerHtml());
        });
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('cookie-consent/_settings/index', [
            'settings' => $this->getSettings(),
            'defaults' => Settings::DEFAULT_COPY,
            'seomatic' => $this->seomaticInstalled(),
            'trackingActive' => $this->trackingActive(),
            'overridden' => $this->getSettings()->enabled !== null,
        ]);
    }

    public function trackingActive(): bool
    {
        $s = $this->getSettings();

        return TrackingDetector::isActive($s->enabled, $this->seomaticScripts(), $s->gtmId, $s->ga4Id);
    }

    private function seomaticInstalled(): bool
    {
        return Craft::$app->getPlugins()->isPluginEnabled('seomatic');
    }

    /**
     * Handles of SEOmatic tracking scripts that will render on this request, or null without SEOmatic.
     * Uses SEOmatic's own prepForRender, so "enabled but ID blank" or per-environment
     * include=false (e.g. local/staging) count as off, the same as SEOmatic treats them.
     *
     * @return string[]|null
     */
    private function seomaticScripts(): ?array
    {
        if (!$this->seomaticInstalled()) {
            return null;
        }
        $seomatic = \nystudio107\seomatic\Seomatic::$plugin;
        $key = \nystudio107\seomatic\models\MetaScriptContainer::CONTAINER_TYPE
            . \nystudio107\seomatic\services\Script::GENERAL_HANDLE;
        // On the front end SEOmatic has loaded containers by now; in the CP settings page it hasn't.
        if (Craft::$app->getRequest()->getIsCpRequest()) {
            $seomatic->metaContainers->loadGlobalMetaContainers(Craft::$app->getSites()->getPrimarySite()->id);
        }
        $container = $seomatic->metaContainers->getMetaContainer($key);
        if (!$container) {
            return [];
        }

        $active = [];
        foreach ($container->data as $handle => $script) {
            $data = [];
            if ($script->prepForRender($data) && $this->varsFilled($script)) {
                $active[] = $handle;
            }
        }

        return $active;
    }

    private function varsFilled(object $script): bool
    {
        // Scripts whose required ID var is empty render nothing useful.
        foreach ((array)($script->vars ?? []) as $var) {
            if (($var['required'] ?? false) && trim((string)($var['value'] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    private function headHtml(): string
    {
        $s = $this->getSettings();
        $html = '<script>' . file_get_contents(__DIR__ . '/web/head.js') . '</script>';

        if ($s->includeCss) {
            $html .= '<style>' . file_get_contents(__DIR__ . '/web/banner.css') . '</style>';
        }

        // Fallback tag only without SEOmatic, so tags never double-fire.
        if ($this->seomaticScripts() === null && $s->enabled !== false) {
            if ($gtm = TrackingDetector::validGtmId($s->gtmId)) {
                $html .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$gtm}');</script>";
            } elseif ($ga4 = TrackingDetector::validGa4Id($s->ga4Id)) {
                $html .= "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$ga4}\"></script><script>gtag('js',new Date());gtag('config','{$ga4}');</script>";
            }
        }

        return $html;
    }

    private function bannerHtml(): string
    {
        $view = Craft::$app->getView();
        $site = Craft::$app->getSites()->getCurrentSite();
        $vars = ['copy' => $this->getSettings()->copyFor($site->handle)];

        $override = '_cookie-consent/banner';
        $html = $view->doesTemplateExist($override, View::TEMPLATE_MODE_SITE)
            ? $view->renderTemplate($override, $vars, View::TEMPLATE_MODE_SITE)
            : $view->renderTemplate('cookie-consent/_banner', $vars, View::TEMPLATE_MODE_CP);

        return $html . '<script>' . file_get_contents(__DIR__ . '/web/banner.js') . '</script>';
    }
}
