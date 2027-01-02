<?php

use yii\db\Migration;

class m270102_100039_create_event_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
        public function safeUp()
    {
        $this->createTable('{{%event}}', [
            'id' => $this->primaryKey(),
            'creator_id' => $this->integer()->notNull(),
            'title' => $this->string(150)->notNull(),
            'description' => $this->text()->notNull(),
            'category' => $this->string(50)->notNull(),
            'location' => $this->string(150)->notNull(),
            'required_skills' => $this->string(255),
            'start_time' => $this->dateTime()->notNull(),
            'end_time' => $this->dateTime()->notNull(),
            'application_deadline' => $this->dateTime()->notNull(),
            'capacity' => $this->integer()->notNull(),
            'status' => $this->string(15)->notNull()->defaultValue('DRAFT'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-event-creator_id', '{{%event}}', 'creator_id', '{{%user}}', 'id', 'RESTRICT');

        $this->createTable('{{%shift}}', [
            'id' => $this->primaryKey(),
            'event_id' => $this->integer()->notNull(),
            'name' => $this->string(50),
            'start_time' => $this->dateTime()->notNull(),
            'end_time' => $this->dateTime()->notNull(),
            'capacity' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-shift-event_id', '{{%shift}}', 'event_id', '{{%event}}', 'id', 'CASCADE');

        $this->createTable('{{%application}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'event_id' => $this->integer()->notNull(),
            'shift_id' => $this->integer()->notNull(),
            'submitted_at' => $this->dateTime()->notNull(),
            'status' => $this->string(15)->notNull()->defaultValue('PENDING'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-application-user_id', '{{%application}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-application-event_id', '{{%application}}', 'event_id', '{{%event}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-application-shift_id', '{{%application}}', 'shift_id', '{{%shift}}', 'id', 'CASCADE');
        $this->createIndex('uq-application-user-shift', '{{%application}}', ['user_id', 'shift_id'], true);
    }

    public function safeDown()
    {
        // pela ordem inversa, por causa das chaves estrangeiras
        $this->dropTable('{{%application}}');
        $this->dropTable('{{%shift}}');
        $this->dropTable('{{%event}}');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m270102_100039_create_event_tables cannot be reverted.\n";

        return false;
    }
    */
}
