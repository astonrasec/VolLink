<?php

declare(strict_types=1);

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Evento de voluntariado.
 *
 * @property int $id
 * @property int $creator_id
 * @property string $title
 * @property string $description
 * @property string $category
 * @property string $location
 * @property string $start_time
 * @property string $end_time
 * @property string $application_deadline
 * @property int $capacity
 * @property string $status
 *
 * @property User $creator
 * @property Shift[] $shifts
 * @property Application[] $applications
 */
class Event extends ActiveRecord
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_ARCHIVED = 'ARCHIVED';

    public static function tableName(): string
    {
        return '{{%event}}';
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
            [['creator_id', 'title', 'description', 'category', 'location', 'start_time', 'end_time', 'application_deadline', 'capacity'], 'required'],
            ['title', 'string', 'max' => 150],
            ['category', 'string', 'max' => 50],
            ['location', 'string', 'max' => 150],
            ['capacity', 'integer', 'min' => 1],
            ['status', 'in', 'range' => array_keys(self::statusLabels())],
            ['end_time', 'compare', 'compareAttribute' => 'start_time', 'operator' => '>'],
            ['application_deadline', 'compare', 'compareAttribute' => 'start_time', 'operator' => '<='],
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Rascunho',
            self::STATUS_PUBLISHED => 'Publicado',
            self::STATUS_CANCELLED => 'Cancelado',
            self::STATUS_COMPLETED => 'Concluído',
            self::STATUS_ARCHIVED => 'Arquivado',
        ];
    }

    public function getStatusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /** Só se cancela um evento publicado. */
    public function canCancel(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /** Arquiva-se o que já esteve público. */
    public function canArchive(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_CANCELLED, self::STATUS_COMPLETED], true);
    }

    public function getCreator(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'creator_id']);
    }

    public function getShifts(): ActiveQuery
    {
        return $this->hasMany(Shift::class, ['event_id' => 'id']);
    }

    public function getApplications(): ActiveQuery
    {
        return $this->hasMany(Application::class, ['event_id' => 'id']);
    }
}