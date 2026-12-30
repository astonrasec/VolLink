<?php

namespace frontend\models;

use yii\base\Model;

class ProfileForm extends Model
{
    public $name;
    public $skills;
    public $birthDate;

    public function rules()
    {
        return [
            [['name', 'birthDate'], 'required'],
            [['name', 'skills'], 'string', 'max' => 255],
            ['birthDate', 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return ['name' => 'Nome', 'skills' => 'Competências', 'birthDate' => 'Data de nascimento'];
    }
}