<?php

namespace frontend\models;

/**
 * Dados de exemplo iguais aos dos mockups.
 * TEMPORÁRIO: é substituído por ActiveRecord quando existir base de dados.
 */
class SampleData
{
    public static function events()
    {
        return [
            [
                'id' => 1, 'title' => 'Limpeza da praia', 'category' => 'Ambiente', 'company' => 'Associação Horizonte',
                'verified' => true, 'date' => '24/11/2026', 'isoDate' => '2026-11-24', 'time' => '09:00–13:00',
                'location' => 'Leiria', 'places' => 50, 'applications' => 42, 'deadline' => '22/11/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 2, 'title' => 'Banco alimentar', 'category' => 'Social', 'company' => 'Câmara Municipal de Leiria',
                'verified' => false, 'date' => '28/11/2026', 'isoDate' => '2026-11-28', 'time' => '14:00–18:00',
                'location' => 'Leiria', 'places' => 30, 'applications' => 18, 'deadline' => '26/11/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 3, 'title' => 'Workshop de CV', 'category' => 'Educação', 'company' => 'Câmara Municipal de Leiria',
                'verified' => false, 'date' => '12/12/2026', 'isoDate' => '2026-12-12', 'time' => '15:00–17:00',
                'location' => 'Leiria', 'places' => 25, 'applications' => 9, 'deadline' => '10/12/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 4, 'title' => 'Apoio a idosos', 'category' => 'Social', 'company' => 'Associação Horizonte',
                'verified' => true, 'date' => '10/10/2026', 'isoDate' => '2026-10-10', 'time' => '10:00–12:00',
                'location' => 'Leiria', 'places' => 20, 'applications' => 20, 'deadline' => '08/10/2026',
                'status' => 'Concluído',
            ],
        ];
    }

    public static function event($id)
    {
        foreach (self::events() as $event) {
            if ($event['id'] == $id) {
                return $event;
            }
        }
        return null;
    }

    public static function companyEvents()
    {
        return array_values(array_filter(self::events(), function ($e) {
            return $e['company'] === 'Associação Horizonte';
        }));
    }

    public static function shifts()
    {
        return [
            ['name' => 'Turno da manhã', 'time' => '09:00–13:00', 'places' => 24, 'present' => 18, 'hours' => '72 h'],
            ['name' => 'Turno da tarde', 'time' => '14:00–18:00', 'places' => 26, 'present' => 17, 'hours' => '52,5 h'],
        ];
    }

    public static function applications()
    {
        return [
            ['eventId' => 1, 'title' => 'Limpeza da praia', 'company' => 'Associação Horizonte', 'date' => '24/11/2026', 'status' => 'Aprovada'],
            ['eventId' => 2, 'title' => 'Banco alimentar', 'company' => 'Câmara Municipal de Leiria', 'date' => '28/11/2026', 'status' => 'Pendente'],
            ['eventId' => 3, 'title' => 'Workshop de CV', 'company' => 'Câmara Municipal de Leiria', 'date' => '12/12/2026', 'status' => 'Rejeitada'],
        ];
    }

    public static function notifications()
    {
        return [
            ['icon' => 'check-circle', 'unread' => true, 'title' => 'A tua candidatura foi aprovada', 'text' => 'A Associação Horizonte aprovou a tua candidatura.', 'when' => 'Hoje, 10:24'],
            ['icon' => 'alarm', 'unread' => true, 'title' => 'Lembrete: Limpeza da praia amanhã às 09:00', 'text' => 'Consulta os detalhes do evento antes de participares.', 'when' => 'Ontem'],
            ['icon' => 'calendar-event', 'unread' => false, 'title' => 'Novo evento da Associação Horizonte', 'text' => 'Foi publicado um novo evento que pode interessar-te.', 'when' => '18/11/2026'],
        ];
    }

    public static function history()
    {
        return [
            ['title' => 'Apoio a idosos', 'info' => '10/10/2026 · Turno da manhã', 'hours' => '2 h'],
            ['title' => 'Recolha solidária', 'info' => '02/09/2026 · Turno completo', 'hours' => '4,5 h'],
            ['title' => 'Limpeza urbana', 'info' => '18/07/2026 · Turno da manhã', 'hours' => '6 h'],
        ];
    }

    public static function volunteers()
    {
        return [
            ['name' => 'Ana Silva', 'email' => 'ana.silva@email.pt', 'event' => 'Limpeza da praia', 'skills' => 'Primeiros socorros', 'date' => '20/11/2026', 'status' => 'Pendente', 'hours' => 4],
        ];
    }
}