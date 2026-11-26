<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Enquiry form used by the public website, the API and the Super Admin (phone / walk-in).
 */
class EnquiryForm extends Model
{
    const SCENARIO_WEBSITE = 'website';

    public $name;
    public $mobile;
    public $category_id;
    public $device_brand_model;
    public $problem;
    public $service_mode = 'not_sure';
    public $address;
    public $pincode;
    public $preferred_at;
    public $consent;
    public $source = 'website';
    /** @var \yii\web\UploadedFile[] */
    public $photos = [];

    public function scenarios()
    {
        $s = parent::scenarios();
        $s[self::SCENARIO_WEBSITE] = $s[self::SCENARIO_DEFAULT];
        return $s;
    }

    public function rules()
    {
        $p = Yii::$app->params;
        return [
            [['name', 'mobile', 'device_brand_model', 'problem', 'address', 'pincode'], 'trim'],
            [['name', 'mobile', 'category_id', 'problem', 'service_mode'], 'required'],
            ['name', 'string', 'max' => 100],
            ['mobile', 'match', 'pattern' => '/^[6-9]\d{9}$/', 'message' => 'Enter a 10 digit mobile number.'],
            ['category_id', 'exist', 'targetClass' => ServiceCategory::class, 'targetAttribute' => 'id',
                'filter' => ['is_active' => 1]],
            ['device_brand_model', 'string', 'max' => 150],
            ['problem', 'string', 'max' => 2000],
            ['service_mode', 'in', 'range' => array_keys(Enquiry::MODES)],
            ['address', 'string', 'max' => 500],
            ['pincode', 'match', 'pattern' => '/^\d{6}$/', 'message' => 'Enter a 6 digit pincode.'],
            [['address', 'pincode'], 'required',
                'when' => function ($m) {
                    return $m->service_mode === 'onsite';
                },
                'whenClient' => "function () { return $('input[name=\"EnquiryForm[service_mode]\"]:checked').val() === 'onsite'; }",
                'message' => '{attribute} is needed for an onsite visit.'],
            ['preferred_at', 'validateDate'],
            ['source', 'in', 'range' => array_keys(Enquiry::SOURCES)],
            ['consent', 'required', 'requiredValue' => 1, 'on' => self::SCENARIO_WEBSITE,
                'message' => 'Please tick the box so the shop can contact you.'],
            ['photos', 'file', 'extensions' => $p['uploadExtensions'], 'maxSize' => $p['uploadMaxSize'],
                'maxFiles' => $p['uploadMaxFiles'], 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels()
    {
        $website = $this->scenario === self::SCENARIO_WEBSITE;
        return [
            'name' => $website ? 'Your name' : 'Customer name',
            'mobile' => 'Mobile number',
            'category_id' => 'Device type',
            'device_brand_model' => 'Brand / model',
            'problem' => 'What is the problem?',
            'service_mode' => $website ? 'Where do you want the service?' : 'Where is the service needed?',
            'preferred_at' => 'Preferred date and time',
            'photos' => 'Photos',
            'consent' => 'I agree to be contacted by the shop about this enquiry.',
        ];
    }

    public function validateDate($attribute)
    {
        if ($this->$attribute !== null && $this->$attribute !== '' && strtotime($this->$attribute) === false) {
            $this->addError($attribute, 'Enter a valid date and time.');
        }
    }

    public function preferredTimestamp()
    {
        return $this->preferred_at ? strtotime($this->preferred_at) : null;
    }
}
