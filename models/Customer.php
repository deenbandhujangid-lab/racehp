<?php

namespace app\models;

/**
 * @property int $id
 * @property string $name
 * @property string $mobile
 * @property string $email
 */
class Customer extends BaseRecord
{
    public static function tableName()
    {
        return 'customers';
    }

    /** One customer per mobile number. */
    public static function findOrCreate($name, $mobile)
    {
        $c = static::findOne(['mobile' => $mobile]) ?: new static(['mobile' => $mobile]);
        $c->name = $name;
        $c->save(false);
        return $c;
    }
}
