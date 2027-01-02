<?php

use yii\db\Migration;

class m270102_091544_seed_demo_users extends Migration
{
    /**
     * {@inheritdoc}
     */
    // [nome, email, estado]  10 = ativo, 9 = inativo
    private const USERS = [
        ['Ana Silva', 'ana.silva@email.pt', 10],
        ['João Pereira', 'joao.pereira@email.pt', 9],
        ['Maria Costa', 'maria@horizonte.pt', 10],
        ['Pedro Santos', 'pedro@gruposol.pt', 9],
        ['Rita Nunes', 'rita@refoodleiria.pt', 10],
        ['Carlos Mendes', 'carlos.mendes@email.pt', 9],
    ];

    public function safeUp()
    {
        $security = Yii::$app->security;
        $rows = [];

        foreach (self::USERS as [$name, $email, $status]) {
            // palavra-passe aleatória: estas contas servem só para ver a lista
            $hash = $security->generatePasswordHash($security->generateRandomString());
            $rows[] = [$name, $security->generateRandomString(), $hash, $email, $status, time(), time()];
        }

        $this->batchInsert('{{%user}}', ['username', 'auth_key', 'password_hash', 'email', 'status', 'created_at', 'updated_at'], $rows);
    }

    public function safeDown()
    {
        // apaga só o que esta migration inseriu
        $this->delete('{{%user}}', ['email' => array_column(self::USERS, 1)]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m270102_091544_seed_demo_users cannot be reverted.\n";

        return false;
    }
    */
}
