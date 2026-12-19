<?php

namespace bloolab\blootrue\migrations;

use bloolab\blootrue\services\Connect;
use craft\db\Migration;

/** 1.1.0: sites that installed 1.0.0 get the connection table. */
class m261116_000000_connect_state extends Migration
{
    public function safeUp(): bool
    {
        return (new Install())->safeUp();
    }

    public function safeDown(): bool
    {
        return true;
    }
}
