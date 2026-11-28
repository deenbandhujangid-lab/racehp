<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Small name => value store for things the Super Admin can change
 * (minimum charges, shop WhatsApp number, invoice details).
 *
 * @property string $name
 * @property string $value
 */
class Setting extends ActiveRecord
{
    private static $cache;

    public static function tableName()
    {
        return 'settings';
    }

    public static function get($name, $default = null)
    {
        if (self::$cache === null) {
            self::$cache = static::find()->select('value')->indexBy('name')->column();
        }
        $value = self::$cache[$name] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set($name, $value)
    {
        $row = static::findOne($name) ?: new static(['name' => $name]);
        $row->value = (string) $value;
        $row->save(false);
        self::$cache = null;
    }
}
