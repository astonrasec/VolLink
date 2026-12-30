<?php

namespace frontend\models;

use yii\base\Model;

class LoginEmailForm extends Model
{
    public $email;
    public $password;

    public function rules()
    {
        return [
            [['email', 'password'], 'required'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels()
    {
        return ['email' => 'Email', 'password' => 'Palavra-passe'];
    }
}