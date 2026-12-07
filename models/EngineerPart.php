<?php

namespace app\models;

/**
 * How many of one part an engineer has in hand.
 *
 * @property int $id
 * @property int $engineer_id
 * @property int $part_id
 * @property int $qty
 * @property int $updated_at
 * @property Part $part
 * @property User $engineer
 */
class EngineerPart extends BaseRecord
{
    public static function tableName()
    {
        return 'engineer_parts';
    }

    public function getPart()
    {
        return $this->hasOne(Part::class, ['id' => 'part_id']);
    }

    public function getEngineer()
    {
        return $this->hasOne(User::class, ['id' => 'engineer_id']);
    }

    /**
     * Parts the engineer has in hand now, by name.
     * @return static[]
     */
    public static function inHand($engineerId)
    {
        return static::find()->joinWith('part')
            ->where(['engineer_parts.engineer_id' => $engineerId])->andWhere(['>', 'engineer_parts.qty', 0])
            ->orderBy('parts.name')->all();
    }
}
