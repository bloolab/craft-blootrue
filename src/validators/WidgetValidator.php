<?php

namespace bloolab\blootrue\validators;

use bloolab\blootrue\models\Widget;
use Craft;
use yii\validators\Validator;

/** A filled-in field must hold a real widget: an id, or an embed code we can read one from. */
class WidgetValidator extends Validator
{
    protected function validateValue($value): ?array
    {
        if ($value === null || $value === '' || $value instanceof Widget) {
            return null;
        }
        return [Craft::t('blootrue', 'That is not a BlooTrue widget ID or embed code. Copy it again from your BlooTrue dashboard.'), []];
    }
}
