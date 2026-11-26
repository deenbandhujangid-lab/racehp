<?php

namespace app\models;

/**
 * @property int $id
 * @property int $job_id
 * @property int $engineer_id
 * @property string $type
 * @property string $note
 * @property string $work_performed
 * @property string $parts_used
 * @property string $customer_confirm_name
 * @property int $resolved
 * @property int $created_at
 * @property User $engineer
 */
class JobWorkLog extends BaseRecord
{
    public static function tableName()
    {
        return 'job_work_logs';
    }

    public function getEngineer()
    {
        return $this->hasOne(User::class, ['id' => 'engineer_id']);
    }
}
