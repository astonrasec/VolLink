<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_details}}`.
 */
class m270102_093502_create_user_details_table extends Migration
{
    /**
     * {@inheritdoc}
     */
        public function safeUp()
    {
        $this->createTable('{{%user_details}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->unique(),
            'name' => $this->string(100)->notNull(),
            'account_type' => $this->string(15)->notNull()->defaultValue('VOLUNTEER'),
            'birth_date' => $this->date(),
            'skills' => $this->string(255),
            'description' => $this->string(500),
            'website' => $this->string(255),
            'location' => $this->string(150),
            'email_verified' => $this->boolean()->notNull()->defaultValue(false),
            'account_status' => $this->string(15)->notNull()->defaultValue('PENDING'),
            'rejection_reason' => $this->string(255),
            'suspended_until' => $this->dateTime(),
            'suspension_reason' => $this->string(255),
            'last_login_at' => $this->dateTime(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-user_details-user_id', '{{%user_details}}', 'user_id', '{{%user}}', 'id', 'CASCADE');

        // um perfil para cada conta que já existe
        $companies = ['maria@horizonte.pt', 'pedro@gruposol.pt', 'rita@refoodleiria.pt'];
        $users = (new \yii\db\Query())->from('{{%user}}')->all($this->db);

        foreach ($users as $user) {
            $isAdmin = $user['username'] === $user['email']; // criado com yii admin/create
            $type = in_array($user['email'], $companies, true) ? 'COMPANY' : 'VOLUNTEER';
            $row = [
                'user_id' => $user['id'],
                'name' => $isAdmin ? 'Sys Admin' : $user['username'],
                'account_type' => $isAdmin ? 'ADMIN' : $type,
                'account_status' => 'APPROVED',
                'created_at' => time(),
                'updated_at' => time(),
            ];

            if ($user['email'] === 'pedro@gruposol.pt') {
                $row['account_status'] = 'PENDING';
            }

            if ($user['email'] === 'joao.pereira@email.pt') {
                $row['account_status'] = 'SUSPENDED';
                $row['suspended_until'] = date('Y-m-d H:i:s', strtotime('+30 days'));
                $row['suspension_reason'] = 'Conta de demonstração suspensa.';
            }

            $this->insert('{{%user_details}}', $row);
        }
    }

    public function safeDown()
    {
        $this->dropTable('{{%user_details}}');
    }
}
