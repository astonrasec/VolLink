<?php

namespace frontend\models;

use yii\base\Model;

class RegisterForm extends Model
{
    public $type = 'volunteer';
    public $name;
    public $email;
    public $password;
    public $passwordRepeat;
    public $birthDate;
    public $terms;

    public function rules()
    {
        return [
            [['type', 'name', 'email', 'password', 'passwordRepeat'], 'required'],
            ['type', 'in', 'range' => ['volunteer', 'company']],
            [['name', 'email'], 'trim'],
            ['name', 'string', 'max' => 255],
            ['email', 'email'],
            // RNF-08: mínimo 8 caracteres, com letras e números
            ['password', 'string', 'min' => 8],
            ['password', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'message' => 'Usa letras e números.'],
            ['passwordRepeat', 'compare', 'compareAttribute' => 'password', 'message' => 'As palavras-passe não coincidem.'],
            // só o voluntário tem data de nascimento (US2 e US10)
            ['birthDate', 'required', 'when' => function ($model) {
                return $model->type === 'volunteer';
            }, 'whenClient' => "function () { return $('input[name=\"RegisterForm[type]\"]:checked').val() === 'volunteer'; }"],
            ['birthDate', 'date', 'format' => 'php:Y-m-d'],
            ['terms', 'required', 'requiredValue' => 1, 'message' => 'Tens de aceitar os termos.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Nome',
            'email' => 'Email',
            'password' => 'Palavra-passe',
            'passwordRepeat' => 'Confirmar palavra-passe',
            'birthDate' => 'Data de nascimento',
            'terms' => 'Aceito os termos e a política de privacidade.',
        ];
    }
}