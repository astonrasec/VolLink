<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Formulário de criar e editar utilizadores (tabelas user e user_details).
 */
class UserForm extends Model
{
    public string $name = '';
    public string $email = '';
    public string $account_type = UserDetails::TYPE_VOLUNTEER;
    public string $password = '';

    private User $user;

    public function __construct(?User $user = null, array $config = [])
    {
        $this->user = $user ?? new User();

        if (!$this->user->isNewRecord) {
            $this->name = $this->user->name;
            $this->email = $this->user->email;
            $this->account_type = $this->user->details?->account_type ?? UserDetails::TYPE_VOLUNTEER;
        }

        parent::__construct($config);
    }

    public function rules(): array
    {
        return [
            [['name', 'email'], 'trim'],
            [['name', 'email', 'account_type'], 'required'],
            ['name', 'string', 'max' => 100],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['email', 'validateEmail'],
            ['account_type', 'in', 'range' => array_keys(UserDetails::typeLabels())],
            // só é obrigatória ao criar; ao editar, vazia mantém a atual
            ['password', 'required', 'when' => fn () => $this->user->isNewRecord, 'enableClientValidation' => false],
            ['password', 'string', 'min' => Yii::$app->params['user.passwordMinLength']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Nome',
            'email' => 'Email',
            'account_type' => 'Tipo de conta',
            'password' => 'Palavra-passe',
        ];
    }

    /** O email não pode ser de outra conta (o login usa o username). */
    public function validateEmail(string $attribute): void
    {
        $query = User::find()->where(['or', ['email' => $this->email], ['username' => $this->email]]);

        if (!$this->user->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->user->id]);
        }

        if ($query->exists()) {
            $this->addError($attribute, 'Este email já está registado.');
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        // duas tabelas: ou grava as duas ou nenhuma
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user = $this->user;

            if ($user->isNewRecord) {
                $user->status = User::STATUS_ACTIVE;
                $user->username = $this->email;
            } elseif ($user->username === $user->email) {
                $user->username = $this->email;
            }

            $user->email = $this->email;

            if ($this->password !== '') {
                $user->setPassword($this->password);

                // termina o "lembrar-me" da conta, menos se for a tua
                if ($user->id !== Yii::$app->user->id) {
                    $user->generateAuthKey();
                }
            }

            $user->save(false);

            $details = $user->details ?? new UserDetails([
                'user_id' => $user->id,
                'account_status' => UserDetails::STATUS_APPROVED,
            ]);
            $details->name = $this->name;
            $details->account_type = $this->account_type;
            $details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}