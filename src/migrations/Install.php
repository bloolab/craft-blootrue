<?php

namespace bloolab\blootrue\migrations;

use bloolab\blootrue\services\Connect;
use craft\db\Migration;

/** The connection lives here, not in plugin settings (project config goes to git). */
class Install extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists(Connect::TABLE)) {
            $this->createTable(Connect::TABLE, [
                'key' => $this->string(40)->notNull(),
                'value' => $this->text(),
                'PRIMARY KEY([[key]])',
            ]);
        }
        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Connect::TABLE);
        return true;
    }
}
