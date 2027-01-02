<?php

declare(strict_types=1);

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Perfil do utilizador (relação 1:1 com user).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $account_type
 * @property string $account_status
 * @property string|null $suspended_until
 * @property string|null $suspension_reason
 * @property string|null $last_login_at
 */
class UserDetails extends ActiveRecord
{
    public const TYPE_VOLUNTEER = 'VOLUNTEER';
    public const TYPE_COMPANY = 'COMPANY';
    public const TYPE_ADMIN = 'ADMIN';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_SUSPENDED = 'SUSPENDED';

    public static function tableName(): string
    {
        return '{{%user_details}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['user_id', 'name'], 'required'],
            ['name', 'string', 'max' => 100],
            ['account_type', 'in', 'range' => array_keys(self::typeLabels())],
            ['account_status', 'in', 'range' => [
                self::STATUS_PENDING,
                self::STATUS_APPROVED,
                self::STATUS_REJECTED,
                self::STATUS_SUSPENDED,
            ]],
            ['suspension_reason', 'string', 'max' => 255],
        ];
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_VOLUNTEER => 'Voluntário',
            self::TYPE_COMPANY => 'Empresa',
            self::TYPE_ADMIN => 'Administrador',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /** Reativa as contas cuja suspensão já acabou. */
    public static function endExpiredSuspensions(): void
    {
        $ids = self::find()
            ->select('user_id')
            ->where(['account_status' => self::STATUS_SUSPENDED])
            ->andWhere(['<=', 'suspended_until', date('Y-m-d H:i:s')])
            ->column();

        if ($ids === []) {
            return;
        }

        // só passa de inativo para ativo: uma conta eliminada continua eliminada
        User::updateAll(['status' => User::STATUS_ACTIVE], ['id' => $ids, 'status' => User::STATUS_INACTIVE]);
        self::updateAll(
            ['account_status' => self::STATUS_APPROVED, 'suspended_until' => null, 'suspension_reason' => null],
            ['user_id' => $ids],
        );
    }
}