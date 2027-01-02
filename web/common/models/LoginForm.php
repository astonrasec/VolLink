<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Login form
 */
class LoginForm extends Model
{
    public string $username = '';
    public string $password = '';
    public bool $rememberMe = true;
    private User|null $_user = null;

    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Email',
            'password' => 'Palavra-passe',
        ];
    }

    public function validatePassword(string $attribute, array|null $params): void
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();

            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Email ou palavra-passe incorretos.');
            }
        }
    }

    public function login(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $user = $this->getUser();

        if (!Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0)) {
            return false;
        }

        UserDetails::updateAll(['last_login_at' => date('Y-m-d H:i:s')], ['user_id' => $user->id]);

        return true;
    }

    protected function getUser(): User|null
    {
        if ($this->_user === null) {
            UserDetails::endExpiredSuspensions();
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}