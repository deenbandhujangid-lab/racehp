<?php

namespace app\models;

/**
 * One part or other charge of a job.
 *
 * @property int $id
 * @property int $job_id
 * @property string $type
 * @property string $description
 * @property float $qty
 * @property float $rate
 * @property float $amount
 * @property int $added_by
 * @property int $created_at
 * @property User $addedBy
 */
class JobCharge extends BaseRecord
{
    const TYPES = ['part' => 'Part', 'other' => 'Other charge'];

    public static function tableName()
    {
        return 'job_charges';
    }

    public function getAddedBy()
    {
        return $this->hasOne(User::class, ['id' => 'added_by']);
    }
}
