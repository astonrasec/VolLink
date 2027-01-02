<?php

use yii\db\Migration;

class m270102_100046_seed_demo_events extends Migration
{
        // email => [nome, user.status, account_status, data de registo, localização, website, descrição]
    private const COMPANIES = [
        'maria@horizonte.pt' => ['Associação Horizonte', 10, 'APPROVED', '2025-06-21', 'Leiria', 'www.horizonte.pt', 'Associação de apoio à comunidade.'],
        'voluntariado@cm-leiria.pt' => ['Câmara Municipal de Leiria', 9, 'PENDING', '2026-11-16', 'Leiria', 'www.cm-leiria.pt', 'Entidade municipal responsável por iniciativas locais de voluntariado.'],
        'pedro@gruposol.pt' => ['Grupo Sol', 9, 'PENDING', '2026-11-18', 'Marinha Grande', 'www.gruposol.pt', 'Grupo empresarial com programa de responsabilidade social.'],
        'rita@refoodleiria.pt' => ['Refood Leiria', 9, 'REJECTED', '2026-10-02', 'Leiria', 'www.re-food.org', 'Recolha e distribuição de excedentes alimentares.'],
        'geral@verdefuturo.pt' => ['Verde Futuro', 9, 'SUSPENDED', '2026-09-11', 'Pombal', 'www.verdefuturo.pt', 'Associação ambiental.'],
    ];

    // [email da empresa, título, estado, dia, categoria]
    private const EVENTS = [
        ['maria@horizonte.pt', 'Limpeza da praia', 'PUBLISHED', '2026-11-24', 'Apoio comunitário'],
        ['voluntariado@cm-leiria.pt', 'Banco alimentar', 'DRAFT', '2026-11-28', 'Apoio social'],
        ['pedro@gruposol.pt', 'Plantação de árvores', 'CANCELLED', '2026-12-02', 'Ambiente'],
        ['maria@horizonte.pt', 'Apoio a idosos', 'COMPLETED', '2026-11-10', 'Apoio social'],
        ['rita@refoodleiria.pt', 'Recolha de roupa', 'ARCHIVED', '2026-10-05', 'Apoio social'],
        ['voluntariado@cm-leiria.pt', 'Workshop de CV', 'PUBLISHED', '2026-12-12', 'Formação'],
    ];

    // contas que esta migration cria (as outras já existiam)
    private const NEW_ACCOUNTS = ['voluntariado@cm-leiria.pt', 'geral@verdefuturo.pt'];

    public function safeUp()
    {
        $ids = [];
        foreach (self::COMPANIES as $email => $company) {
            $ids[$email] = $this->saveCompany($email, $company);
        }

        $shifts = [];
        foreach (self::EVENTS as [$email, $title, $status, $day, $category]) {
            $company = self::COMPANIES[$email];
            $this->insert('{{%event}}', [
                'creator_id' => $ids[$email],
                'title' => $title,
                'description' => "Atividade de voluntariado aberta à comunidade, organizada por {$company[0]}.",
                'category' => $category,
                'location' => $company[4],
                'start_time' => "$day 09:00:00",
                'end_time' => "$day 13:00:00",
                'application_deadline' => date('Y-m-d 23:59:00', strtotime("$day -2 days")),
                'capacity' => 50,
                'status' => $status,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $eventId = (int) $this->db->getLastInsertID();

            $this->insert('{{%shift}}', [
                'event_id' => $eventId,
                'name' => 'Turno da manhã',
                'start_time' => "$day 09:00:00",
                'end_time' => "$day 13:00:00",
                'capacity' => 24,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $shifts[$title] = [$eventId, (int) $this->db->getLastInsertID()];
        }

        $this->seedApplications($shifts);
    }

    public function safeDown()
    {
        $ids = (new \yii\db\Query())->select('id')->from('{{%user}}')
            ->where(['email' => array_keys(self::COMPANIES)])->column($this->db);

        // os turnos e as candidaturas desaparecem com o evento (CASCADE)
        $this->delete('{{%event}}', ['creator_id' => $ids]);
        $this->delete('{{%user}}', ['email' => self::NEW_ACCOUNTS]);
    }

    /** Cria ou atualiza a conta e o perfil de uma empresa; devolve o id. */
    private function saveCompany(string $email, array $company): int
    {
        [$name, $status, $accountStatus, $registered, $location, $website, $description] = $company;

        $id = (new \yii\db\Query())->select('id')->from('{{%user}}')->where(['email' => $email])->scalar($this->db);

        if ($id === false) {
            $security = Yii::$app->security;
            $this->insert('{{%user}}', [
                'username' => $name,
                'auth_key' => $security->generateRandomString(),
                'password_hash' => $security->generatePasswordHash($security->generateRandomString()),
                'email' => $email,
                'status' => $status,
                'created_at' => strtotime($registered),
                'updated_at' => time(),
            ]);
            $id = $this->db->getLastInsertID();
        } else {
            $this->update('{{%user}}', ['status' => $status, 'created_at' => strtotime($registered)], ['id' => $id]);
        }

        $profile = [
            'name' => $name,
            'account_type' => 'COMPANY',
            'account_status' => $accountStatus,
            'location' => $location,
            'website' => $website,
            'description' => $description,
            'rejection_reason' => $accountStatus === 'REJECTED' ? 'Dados da organização por confirmar.' : null,
            'suspended_until' => $accountStatus === 'SUSPENDED' ? date('Y-m-d H:i:s', strtotime('+1 year')) : null,
            'suspension_reason' => $accountStatus === 'SUSPENDED' ? 'Conta de demonstração suspensa.' : null,
            'updated_at' => time(),
        ];

        $exists = (new \yii\db\Query())->from('{{%user_details}}')->where(['user_id' => $id])->exists($this->db);
        if ($exists) {
            $this->update('{{%user_details}}', $profile, ['user_id' => $id]);
        } else {
            $this->insert('{{%user_details}}', $profile + ['user_id' => $id, 'created_at' => time()]);
        }

        return (int) $id;
    }

    /** Algumas candidaturas de voluntários de demonstração, para haver contagens. */
    private function seedApplications(array $shifts): void
    {
        $volunteers = (new \yii\db\Query())->select('id')->from('{{%user}}')
            ->where(['email' => ['ana.silva@email.pt', 'joao.pereira@email.pt', 'carlos.mendes@email.pt']])
            ->column($this->db);

        foreach (['Limpeza da praia', 'Workshop de CV'] as $title) {
            [$eventId, $shiftId] = $shifts[$title];

            foreach ($volunteers as $userId) {
                $this->insert('{{%application}}', [
                    'user_id' => $userId,
                    'event_id' => $eventId,
                    'shift_id' => $shiftId,
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'status' => 'PENDING',
                    'created_at' => time(),
                    'updated_at' => time(),
                ]);
            }
        }
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m270102_100046_seed_demo_events cannot be reverted.\n";

        return false;
    }
    */
}
