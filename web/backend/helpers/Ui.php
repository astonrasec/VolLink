<?php

declare(strict_types=1);

namespace backend\helpers;

use yii\helpers\Html;

// Código que se repete no back-office
class Ui
{
    /** Etiqueta colorida de um estado. */
    public static function badge(string $status): string
    {
        $colors = [
            'Ativo' => 'green', 'Publicado' => 'green', 'APPROVED' => 'green',
            'Pendente' => 'amber', 'PENDING' => 'amber',
            'Suspenso' => 'red', 'Rejeitado' => 'red',
            'Cancelado' => 'red', 'REJECTED' => 'red', 'SUSPENDED' => 'red',
            'Concluído' => 'blue',
        ];
        return Html::tag('span', '&bull; ' . Html::encode($status), ['class' => 'vl-badge vl-' . ($colors[$status] ?? 'gray')]);
    }

    /** "Ana Silva" -> círculo com "AS" */
    public static function avatar(string $name): string
    {
        $words = explode(' ', $name);
        $initials = mb_substr($words[0], 0, 1) . mb_substr($words[1] ?? '', 0, 1);
        return Html::tag('span', Html::encode(mb_strtoupper($initials)), ['class' => 'vl-avatar mr-2']);
    }

    /** Avatar seguido do nome, para as tabelas. */
    public static function person(string $name): string
    {
        return self::avatar($name) . Html::encode($name);
    }
}