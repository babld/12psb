<?php

use yii\db\Migration;

/**
 * Class m250916_045013_alter_settings
 */
class m250916_045013_alter_settings extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('{{%setting}}', 'value', $this->text());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('{{%setting}}', 'value', $this->string(2048));
    }
}
