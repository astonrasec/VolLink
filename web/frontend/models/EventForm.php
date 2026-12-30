<?php

namespace frontend\models;

use yii\base\Model;

class EventForm extends Model
{
    public $title;
    public $description;
    public $category = 'Ambiente';
    public $location;
    public $startAt;
    public $endAt;
    public $deadline;
    public $capacity;
    public $skills;

    public function rules()
    {
        return [
            // US5: todos os campos são obrigatórios
            [['title', 'description', 'category', 'location', 'startAt', 'endAt', 'deadline', 'capacity', 'skills'], 'required'],
            [['title', 'location', 'skills'], 'string', 'max' => 255],
            ['description', 'string'],
            ['category', 'in', 'range' => ['Ambiente', 'Social', 'Educação']],
            ['capacity', 'integer', 'min' => 1],
            [['startAt', 'endAt'], 'datetime', 'format' => 'php:Y-m-d\TH:i'],
            ['deadline', 'date', 'format' => 'php:Y-m-d'],
            // as datas vêm em formato ISO, por isso comparam-se como texto
            ['endAt', 'compare', 'compareAttribute' => 'startAt', 'operator' => '>', 'enableClientValidation' => false,
                'message' => 'O fim tem de ser depois do início.'],
            ['deadline', 'compare', 'compareAttribute' => 'startAt', 'operator' => '<', 'enableClientValidation' => false,
                'message' => 'O prazo tem de ser antes do início.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Título',
            'description' => 'Descrição',
            'category' => 'Categoria',
            'location' => 'Localização',
            'startAt' => 'Início',
            'endAt' => 'Fim',
            'deadline' => 'Prazo de candidatura',
            'capacity' => 'Capacidade',
            'skills' => 'Competências necessárias',
        ];
    }
}