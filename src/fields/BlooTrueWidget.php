<?php

namespace bloolab\blootrue\fields;

use bloolab\blootrue\models\Widget;
use bloolab\blootrue\Plugin;
use bloolab\blootrue\services\Connect;
use bloolab\blootrue\validators\WidgetValidator;
use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\helpers\Cp;
use yii\db\Schema;

/**
 * "BlooTrue Widget" field: the editor pastes a widget ID or the whole embed
 * code. The value is a Widget (or null when empty); the database keeps only
 * the id (or the showcase / photo-quote mount class). A value we can't read a
 * widget from stays as the typed string until the validator refuses it, so it
 * is never saved and never rendered.
 */
class BlooTrueWidget extends Field
{
    public static function displayName(): string
    {
        return Craft::t('blootrue', 'BlooTrue Widget');
    }

    public static function icon(): string
    {
        return 'star';
    }

    public static function phpType(): string
    {
        return sprintf('\\%s|null', Widget::class);
    }

    public static function dbType(): string
    {
        return Schema::TYPE_STRING;
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof Widget || $value === null) {
            return $value;
        }
        // From the edit form: a widget picked from the connected account wins (it
        // must be in the account's list right now), else the pasted ID or code.
        if (is_array($value)) {
            $picked = trim((string)($value['picked'] ?? ''));
            if ($picked !== '') {
                return Plugin::getInstance()->connect->picked($picked) !== null ? Widget::from($picked) : $picked;
            }
            $value = (string)($value['raw'] ?? '');
        }
        $raw = trim((string)$value);
        if ($raw === '') {
            return null;
        }
        return Widget::from($raw) ?? $raw;
    }

    public function serializeValue(mixed $value, ?ElementInterface $element): mixed
    {
        return $value instanceof Widget ? (string)$value : null;
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $options = [];
        foreach (Plugin::getInstance()->connect->widgets() as $w) {
            $options[] = ['label' => $w['name'] . ' (' . ($w['type'] === 'reviews' ? ($w['source'] ?: 'reviews') : $w['type']) . ')', 'value' => Connect::key($w)];
        }
        $current = $value instanceof Widget ? 'blootrue-' . $value->type . '-' . $value->id : '';
        $html = '';
        if ($options) {
            array_unshift($options, ['label' => Craft::t('blootrue', '- Paste an ID or embed code below instead -'), 'value' => '']);
            $html .= Cp::selectHtml(['id' => $this->getInputId() . '-picked', 'name' => $this->handle . '[picked]', 'options' => $options, 'value' => $current]);
        } else {
            $html .= '<p class="light">' . Craft::t('blootrue', 'Connect your BlooTrue account in Settings > Plugins > BlooTrue Reviews to pick a widget from a list.') . '</p>';
        }
        return $html . Cp::textareaHtml([
            'id' => $this->getInputId(),
            'name' => $this->handle . '[raw]',
            'value' => $value === null || ($options && $current !== '') ? '' : (string)$value,
            'rows' => 2,
            'placeholder' => 'AbCdEfGhIjKl',
        ]);
    }

    public function getElementValidationRules(): array
    {
        return [[WidgetValidator::class]];
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        return $value instanceof Widget ? htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') : '';
    }
}
