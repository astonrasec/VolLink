<?php

namespace frontend\models;

use yii\base\Model;

class ShiftForm extends Model
{
    public $name;
    public $start;
    public $end;
    public $places;

    public function rules()
    {
        return [
            [['name', 'start', 'end', 'places'], 'required'],
            ['name', 'string', 'max' => 100],
            [['start', 'end'], 'time', 'format' => 'php:H:i'],
            ['end', 'compare', 'compareAttribute' => 'start', 'operator' => '>', 'enableClientValidation' => false,
                'message' => 'O fim tem de ser depois do início.'],
            ['places', 'integer', 'min' => 1],
        ];
    }

    public function attributeLabels()
    {
        return ['name' => 'Nome do turno', 'start' => 'Início', 'end' => 'Fim', 'places' => 'Vagas'];
    }
}