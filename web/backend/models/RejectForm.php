<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Rejeição de uma conta de empresa, com o motivo (RF-BO-06).
 */
class RejectForm extends Model
{
    public string $reason = '';

    public function rules(): array
    {
        return [
            ['reason', 'trim'],
            ['reason', 'required'],
            ['reason', 'string', 'max' => 255],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'reason' => 'Motivo da rejeição',
        ];
    }

    public function apply(User $user): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user->status = User::STATUS_INACTIVE;
            $user->save(false);

            $user->details->account_status = UserDetails::STATUS_REJECTED;
            $user->details->rejection_reason = $this->reason;
            $user->details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}