<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Suspensão de um utilizador, com motivo e duração (RF-BO-03).
 */
class SuspendForm extends Model
{
    public string $reason = '';
    public string $days = '7';

    public function rules(): array
    {
        return [
            ['reason', 'trim'],
            [['reason', 'days'], 'required'],
            ['reason', 'string', 'max' => 255],
            ['days', 'integer', 'min' => 1, 'max' => 365],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'reason' => 'Motivo',
            'days' => 'Duração (dias)',
        ];
    }

    public function apply(User $user): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user->status = User::STATUS_INACTIVE; // deixa de conseguir entrar
            $user->save(false);

            $details = $user->details ?? new UserDetails(['user_id' => $user->id, 'name' => $user->username]);
            $details->account_status = UserDetails::STATUS_SUSPENDED;
            $details->suspension_reason = $this->reason;
            $details->suspended_until = date('Y-m-d H:i:s', strtotime("+{$this->days} days"));
            $details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}