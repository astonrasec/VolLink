<?php

namespace frontend\models;

use yii\base\Model;

class RecoverForm extends Model
{
    public $email;

    public function rules()
    {
        return [
            ['email', 'required'],
            ['email', 'email'],
        ];
    }
}