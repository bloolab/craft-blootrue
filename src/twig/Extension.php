<?php

namespace bloolab\blootrue\twig;

use bloolab\blootrue\models\Widget;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/** {{ blootrue('AbCdEfGhIjKl') }}, {{ blootrue(entry.myField) }} or a pasted embed code. Anything else prints nothing. */
class Extension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('blootrue', [$this, 'render']),
        ];
    }

    public function render(mixed $value): Markup|string
    {
        $w = Widget::from($value);
        return $w === null ? '' : $w->render();
    }
}
