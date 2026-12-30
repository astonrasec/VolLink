<?php

namespace frontend\models;

use yii\base\Model;

class PasswordForm extends Model
{
    public $current;
    public $new;
    public $repeat;

    public function rules()
    {
        return [
            [['current', 'new', 'repeat'], 'required'],
            ['new', 'string', 'min' => 8],
            ['new', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'message' => 'Usa letras e números.'],
            ['repeat', 'compare', 'compareAttribute' => 'new', 'message' => 'As palavras-passe não coincidem.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'current' => 'Palavra-passe atual',
            'new' => 'Nova palavra-passe',
            'repeat' => 'Confirmar palavra-passe',
        ];
    }
}