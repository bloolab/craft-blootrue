<?php

namespace bloolab\blootrue\models;

use bloolab\blootrue\Embed;
use Craft;
use craft\web\View;
use Twig\Markup;

/**
 * A BlooTrue widget: the value of a BlooTrue Widget field, and what
 * blootrue() takes. {{ entry.myField.render() }} or {{ blootrue(entry.myField) }}
 * prints the mount element and registers the loader once per page (footer,
 * async), so templates only need Craft's usual {{ endBody() }}.
 */
class Widget
{
    public function __construct(public readonly string $type, public readonly string $id)
    {
    }

    public static function from(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }
        if (!is_string($value)) {
            return null;
        }
        $w = Embed::parse($value);
        return $w === null ? null : new self($w['type'], $w['id']);
    }

    public function render(): Markup
    {
        $w = ['type' => $this->type, 'id' => $this->id];
        $src = Embed::loader($w);
        Craft::$app->getView()->registerJsFile($src, ['async' => true, 'position' => View::POS_END], 'blootrue:' . $src);
        return new Markup(Embed::mount($w), 'UTF-8');
    }

    /** The stored form (an id, or the mount class for showcase / photo quote). */
    public function __toString(): string
    {
        return Embed::canonical(['type' => $this->type, 'id' => $this->id]);
    }
}
