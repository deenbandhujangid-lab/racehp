<?php

namespace app\models;

/**
 * @property int $id
 * @property int $job_id
 * @property string $status
 * @property int $user_id
 * @property string $note
 * @property int $created_at
 * @property User $user
 */
class JobStatusHistory extends BaseRecord
{
    public static function tableName()
    {
        return 'job_status_history';
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
