<?php

namespace bloolab\blootrue;

use bloolab\blootrue\fields\BlooTrueWidget;
use bloolab\blootrue\services\Connect;
use bloolab\blootrue\twig\Extension;
use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use yii\base\Event;

/**
 * BlooTrue Reviews for Craft CMS 5: a "BlooTrue Widget" field type and a
 * blootrue() Twig function. Both print the frozen public embed.
 * 1.1.0: Settings > Plugins > BlooTrue Reviews connects the account like the
 * WordPress plugin; the field then lists its widgets.
 *
 * @property-read Connect $connect
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.1.0';
    public bool $hasCpSettings = true;

    public static function config(): array
    {
        return ['components' => ['connect' => Connect::class]];
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('blootrue/settings.twig', [
            'connection' => $this->connect->connection(),
            'widgets' => $this->connect->widgets(),
        ]);
    }

    protected function beforeUninstall(): void
    {
        // Tell BlooTrue the plugin is gone (install counts stay real), then forget the token.
        $this->connect->report('uninstalled');
        $this->connect->disconnect();
    }

    public function init(): void
    {
        parent::init();

        Event::on(Fields::class, Fields::EVENT_REGISTER_FIELD_TYPES, function(RegisterComponentTypesEvent $event) {
            $event->types[] = BlooTrueWidget::class;
        });

        Craft::$app->getView()->registerTwigExtension(new Extension());
    }
}
