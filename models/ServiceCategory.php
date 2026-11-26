<?php

namespace app\models;

use yii\helpers\ArrayHelper;

/**
 * @property int $id
 * @property string $name
 * @property string $description
 */
class ServiceCategory extends BaseRecord
{
    public static function tableName()
    {
        return 'service_categories';
    }

    public static function active()
    {
        return static::find()->where(['is_active' => 1])->orderBy('sort_order')->all();
    }

    public static function options()
    {
        return ArrayHelper::map(static::active(), 'id', 'name');
    }
}
