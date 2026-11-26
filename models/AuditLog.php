<?php

namespace app\models;

use Yii;

/**
 * Record of important Super Admin actions.
 */
class AuditLog extends BaseRecord
{
    public static function tableName()
    {
        return 'audit_logs';
    }

    public static function add($action, $entity = null, $entityId = null, $details = null)
    {
        (new static([
            'user_id' => Yii::$app->has('user') ? Yii::$app->user->id : null,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'details' => $details ? mb_substr($details, 0, 250) : null,
        ]))->save(false);
    }
}
