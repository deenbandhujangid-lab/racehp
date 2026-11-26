<?php

namespace app\models;

/**
 * One row for every time a job is given to an engineer. Rows are never overwritten.
 *
 * @property int $id
 * @property int $job_id
 * @property int $engineer_id
 * @property int $assigned_by
 * @property string $status
 * @property string $reason
 * @property int $created_at
 * @property int $responded_at
 * @property User $engineer
 */
class JobAssignment extends BaseRecord
{
    public static function tableName()
    {
        return 'job_assignments';
    }

    public function getEngineer()
    {
        return $this->hasOne(User::class, ['id' => 'engineer_id']);
    }
}
