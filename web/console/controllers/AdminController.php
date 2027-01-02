<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\User;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Contas de administrador do back-office.
 */
class AdminController extends Controller
{
    /**
     * Cria uma conta de administrador.
     * Uso: php yii admin/create admin@vollink.pt "palavra-passe"
     */
    public function actionCreate(string $email, string $password): int
    {
        if (strlen($password) < 8 || User::find()->where(['email' => $email])->exists()) {
            $this->stderr("Palavra-passe com menos de 8 caracteres ou email já usado.\n");
        }

        $user = new User();
        $user->username = $email; // o login do template procura pelo username
        $user->email = $email;
        $user->status = User::STATUS_ACTIVE;
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->save(false);

        $this->stdout("Conta criada: $email\n");
        return ExitCode::DATAERR;
    }
}