<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Pesquisa e filtro da lista de utilizadores.
 */
class UserSearch extends User
{
    /** Texto da caixa de pesquisa (nome ou email). */
    public ?string $q = null;

    public function rules(): array
    {
        return [
            ['q', 'string'],
            ['status', 'integer'],
        ];
    }

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function search(array $params): ActiveDataProvider
    {
        // os eliminados (soft delete) nunca aparecem
        $query = User::find()->where(['!=', 'status', User::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
        ]);

        $this->load($params, '');

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere(['status' => $this->status]);
        $query->andFilterWhere(['or', ['like', 'username', $this->q], ['like', 'email', $this->q]]);

        return $dataProvider;
    }
}