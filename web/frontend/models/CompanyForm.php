<?php

namespace frontend\models;

use yii\base\Model;

class CompanyForm extends Model
{
    public $name = 'Associação Horizonte';
    public $description = 'A Associação Horizonte promove a inclusão social e o envolvimento da comunidade através de projetos de voluntariado.';
    public $website = 'https://horizonte.pt';
    public $location = 'Leiria';

    public function rules()
    {
        return [
            [['name', 'description', 'location'], 'required'],
            [['name', 'location'], 'string', 'max' => 255],
            ['description', 'string'],
            ['website', 'url'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Nome da organização',
            'description' => 'Descrição',
            'website' => 'Website',
            'location' => 'Localização',
        ];
    }
}