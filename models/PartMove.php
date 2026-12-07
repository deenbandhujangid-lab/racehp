<?php

namespace app\models;

/**
 * One movement of stock (history).
 *
 * @property int $id
 * @property int $part_id
 * @property string $type
 * @property int $qty
 * @property int $engineer_id
 * @property int $job_id
 * @property int $user_id
 * @property int $created_at
 * @property Part $part
 * @property User $engineer
 * @property ServiceJob $job
 */
class PartMove extends BaseRecord
{
    public static function tableName()
    {
        return 'part_moves';
    }

    public static function add($type, $partId, $qty, $engineerId = null, $jobId = null, $userId = null)
    {
        (new static([
            'type' => $type,
            'part_id' => $partId,
            'qty' => $qty,
            'engineer_id' => $engineerId,
            'job_id' => $jobId,
            'user_id' => $userId,
        ]))->save(false);
    }

    public function getPart()
    {
        return $this->hasOne(Part::class, ['id' => 'part_id']);
    }

    public function getEngineer()
    {
        return $this->hasOne(User::class, ['id' => 'engineer_id']);
    }

    public function getJob()
    {
        return $this->hasOne(ServiceJob::class, ['id' => 'job_id']);
    }

    /** One simple line for the Super Admin, for example "Given to Ravi". */
    public function adminText()
    {
        $who = $this->engineer ? $this->engineer->name : 'engineer';
        $job = $this->job ? ' on job ' . $this->job->job_no : '';
        switch ($this->type) {
            case 'stock_in':
                return 'Added to shop stock';
            case 'correction':
                return 'Shop stock corrected';
            case 'given':
                return "Given to $who";
            case 'taken_back':
                return "Taken back from $who";
            case 'used':
                return "Used by $who$job";
            case 'use_cancelled':
                return "Use cancelled$job, back with $who";
        }
        return ucfirst(str_replace('_', ' ', $this->type));
    }

    /** The same movement in the engineer's words. */
    public function engineerText()
    {
        $job = $this->job ? ' on job ' . $this->job->job_no : '';
        switch ($this->type) {
            case 'given':
                return 'Given to you by the shop';
            case 'taken_back':
                return 'Taken back by the shop';
            case 'used':
                return "Used$job";
            case 'use_cancelled':
                return "Use cancelled$job, back with you";
        }
        return ucfirst(str_replace('_', ' ', $this->type));
    }

    /** +1 when the engineer's count went up, -1 when it went down. */
    public function engineerSign()
    {
        return in_array($this->type, ['given', 'use_cancelled'], true) ? 1 : -1;
    }
}
