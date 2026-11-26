<?php

namespace app\models;

use Yii;

/**
 * @property int $id
 * @property int $enquiry_id
 * @property int $job_id
 * @property int $uploaded_by
 * @property string $file_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property int $created_at
 */
class JobAttachment extends BaseRecord
{
    public static function tableName()
    {
        return 'job_attachments';
    }

    public function fullPath()
    {
        return Yii::getAlias(Yii::$app->params['uploadPath']) . '/' . $this->file_path;
    }
}
