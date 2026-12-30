<?php

namespace frontend\helpers;

use yii\helpers\Html;

// Codigo que se repete

class Ui
{
    /** Etiqueta colorida de um estado. */
    public static function badge($status)
    {
        $colors = [
            'Aprovada' => 'green', 'Publicado' => 'green', 'Concluído' => 'green',
            'Pendente' => 'amber',
            'Rejeitada' => 'red', 'Cancelado' => 'red',
        ];
        return Html::tag('span', Html::encode($status), ['class' => 'vl-badge vl-' . ($colors[$status] ?? 'gray')]);
    }

    /** "Ana Silva" -> "AS" */
    public static function initials($name)
    {
        $words = explode(' ', $name);
        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr(end($words), 0, 1));
    }

    public static function avatar($name, $class = '')
    {
        return Html::tag('span', Html::encode(self::initials($name)), ['class' => 'vl-avatar ' . $class]);
    }

    /** Cartão com número, usado no dashboard, resumo e relatório. */
    public static function stat($label, $value, $icon)
    {
        return '<div class="col"><div class="vl-card p-3 h-100 d-flex justify-content-between align-items-start">'
            . '<div><div class="small text-secondary">' . Html::encode($label) . '</div>'
            . '<div class="fs-3 fw-bold">' . Html::encode($value) . '</div></div>'
            . '<span class="vl-icon"><i class="bi bi-' . $icon . '"></i></span></div></div>';
    }
}