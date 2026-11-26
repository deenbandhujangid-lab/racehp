<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Engineer's completion form (SRS 7.6).
 */
class CompleteForm extends Model
{
    public $work_performed;
    public $note;
    public $parts_used;
    public $customer_confirm_name;
    public $resolved = 1;
    public $revisit_reason;
    /** @var \yii\web\UploadedFile[] */
    public $photos = [];

    public function rules()
    {
        $p = Yii::$app->params;
        return [
            [['work_performed', 'note', 'parts_used', 'customer_confirm_name', 'revisit_reason'], 'trim'],
            [['work_performed', 'resolved'], 'required'],
            ['resolved', 'boolean'],
            [['work_performed', 'note', 'parts_used'], 'string', 'max' => 2000],
            ['customer_confirm_name', 'string', 'max' => 100],
            ['revisit_reason', 'string', 'max' => 250],
            ['revisit_reason', 'required',
                'when' => function ($m) {
                    return !$m->resolved;
                },
                'whenClient' => "function () { return $('input[name=\"CompleteForm[resolved]\"]:checked').val() === '0'; }",
                'message' => 'Please write why a revisit is needed.'],
            ['photos', 'file', 'extensions' => $p['uploadExtensions'], 'maxSize' => $p['uploadMaxSize'],
                'maxFiles' => $p['uploadMaxFiles'], 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels()
    {
        return [
            'work_performed' => 'Work done',
            'note' => 'Final remarks',
            'parts_used' => 'Parts / materials used',
            'customer_confirm_name' => 'Customer name who confirmed (optional)',
            'resolved' => 'Is the problem solved?',
            'revisit_reason' => 'Why is a revisit needed?',
            'photos' => 'Before / after photos',
        ];
    }
}
