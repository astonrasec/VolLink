<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Pesquisa e filtro da lista de utilizadores.
 */
class UserSearch extends User
{
    /** Texto da caixa de pesquisa (nome ou email). */
    public ?string $q = null;

    /** Estado escolhido na lista. */
    public ?string $state = null;

    public function rules(): array
    {
        return [
            [['q', 'state'], 'string'],
        ];
    }

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public static function states(): array
    {
        return [
            'active' => 'Ativo',
            'inactive' => 'Inativo',
            'suspended' => 'Suspenso',
            'pending' => 'Pendente',
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        UserDetails::endExpiredSuspensions();

        // os eliminados (soft delete) nunca aparecem
        $query = User::find()
            ->joinWith('details')
            ->where(['!=', 'user.status', User::STATUS_DELETED])
            ->orderBy(['user.id' => SORT_ASC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
            'sort' => false,
        ]);

        $this->load($params, '');

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'or',
            ['like', 'user_details.name', $this->q],
            ['like', 'user.email', $this->q],
        ]);

        $special = [UserDetails::STATUS_SUSPENDED, UserDetails::STATUS_PENDING];

        switch ($this->state) {
            case 'active':
                $query->andWhere(['user.status' => User::STATUS_ACTIVE]);
                break;
            case 'suspended':
                $query->andWhere([
                    'user.status' => User::STATUS_INACTIVE,
                    'user_details.account_status' => UserDetails::STATUS_SUSPENDED,
                ]);
                break;
            case 'pending':
                $query->andWhere([
                    'user.status' => User::STATUS_INACTIVE,
                    'user_details.account_status' => UserDetails::STATUS_PENDING,
                ]);
                break;
            case 'inactive':
                $query->andWhere(['user.status' => User::STATUS_INACTIVE])
                    ->andWhere(['or',
                        ['user_details.account_status' => null],
                        ['not in', 'user_details.account_status', $special],
                    ]);
                break;
        }

        return $dataProvider;
    }
}