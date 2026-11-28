<?php

namespace app\models;

/**
 * @property int $id
 * @property int $job_id
 * @property string $mobile
 * @property string $message
 * @property string $status  sent | failed | not_set_up
 * @property string $error
 * @property int $created_at
 */
class WhatsappLog extends BaseRecord
{
    public static function tableName()
    {
        return 'whatsapp_logs';
    }
}
