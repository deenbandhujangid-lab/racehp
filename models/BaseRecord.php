<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Fills created_at / updated_at (UTC unix time) automatically.
 */
abstract class BaseRecord extends ActiveRecord
{
    public function beforeSave($insert)
    {
        if ($insert && $this->hasAttribute('created_at') && !$this->created_at) {
            $this->created_at = time();
        }
        if ($this->hasAttribute('updated_at')) {
            $this->updated_at = time();
        }
        return parent::beforeSave($insert);
    }
}
