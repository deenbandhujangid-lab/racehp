<?php

namespace app\models;

/**
 * A part / item of the shop's stock.
 *
 * @property int $id
 * @property string $name
 * @property float $price  price for the customer
 * @property int $qty      how many are in the shop (not given to an engineer)
 * @property int $created_at
 * @property int $updated_at
 * @property EngineerPart[] $holdings
 */
class Part extends BaseRecord
{
    public static function tableName()
    {
        return 'parts';
    }

    /** Engineers who have this part in hand. */
    public function getHoldings()
    {
        return $this->hasMany(EngineerPart::class, ['part_id' => 'id'])->andWhere(['>', 'engineer_parts.qty', 0]);
    }

    /** How many of this part are with engineers. */
    public function withEngineers()
    {
        $sum = 0;
        foreach ($this->holdings as $h) {
            $sum += (int) $h->qty;
        }
        return $sum;
    }
}
