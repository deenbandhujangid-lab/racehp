<?php

namespace app\models;

use yii\base\Model;

/**
 * Super Admin form to create a job (new, or from an enquiry).
 */
class JobForm extends Model
{
    public $name;
    public $mobile;
    public $category_id;
    public $device_brand_model;
    public $problem;
    public $service_mode = 'onsite';
    public $priority = 'normal';
    public $address;
    public $pincode;
    public $scheduled_at;
    public $admin_notes;
    /** Optional: assign this engineer right after the job is saved. */
    public $engineer_id;

    public function validateEngineer($attribute)
    {
        $engineer = User::findOne(['id' => (int) $this->$attribute, 'role' => User::ROLE_ENGINEER, 'is_active' => 1]);
        if (!$engineer || !$engineer->profile) {
            $this->addError($attribute, 'Please select an active engineer.');
        } elseif (!$engineer->profile->canDo($this->service_mode)) {
            $this->addError($attribute, "{$engineer->name} does not do {$this->service_mode} work.");
        }
    }

    public function rules()
    {
        return [
            ['engineer_id', 'validateEngineer'],
            [['name', 'mobile', 'device_brand_model', 'problem', 'address', 'pincode', 'admin_notes'], 'trim'],
            [['name', 'mobile', 'category_id', 'problem', 'service_mode', 'priority'], 'required'],
            ['name', 'string', 'max' => 100],
            ['mobile', 'match', 'pattern' => '/^[6-9]\d{9}$/', 'message' => 'Enter a 10 digit mobile number.'],
            ['category_id', 'exist', 'targetClass' => ServiceCategory::class, 'targetAttribute' => 'id'],
            ['device_brand_model', 'string', 'max' => 150],
            [['problem', 'admin_notes'], 'string', 'max' => 2000],
            ['service_mode', 'in', 'range' => array_keys(ServiceJob::MODES)],
            ['priority', 'in', 'range' => array_keys(ServiceJob::PRIORITIES)],
            ['address', 'string', 'max' => 500],
            ['pincode', 'match', 'pattern' => '/^\d{6}$/', 'message' => 'Enter a 6 digit pincode.'],
            ['address', 'required',
                'when' => function ($m) {
                    return $m->service_mode === 'onsite';
                },
                'whenClient' => "function () { return $('#jobform-service_mode').val() === 'onsite'; }",
                'message' => 'Address is needed for an onsite job.'],
            ['scheduled_at', 'validateDate'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Customer name',
            'mobile' => 'Customer mobile',
            'category_id' => 'Device type',
            'device_brand_model' => 'Brand / model',
            'problem' => 'Problem',
            'service_mode' => 'Service type',
            'scheduled_at' => 'Visit / work date and time',
            'admin_notes' => 'Instructions for the engineer',
            'engineer_id' => 'Assign engineer',
        ];
    }

    public function validateDate($attribute)
    {
        if ($this->$attribute !== null && $this->$attribute !== '' && strtotime($this->$attribute) === false) {
            $this->addError($attribute, 'Enter a valid date and time.');
        }
    }

    public function fillFromEnquiry(Enquiry $e)
    {
        $this->name = $e->customer->name;
        $this->mobile = $e->customer->mobile;
        $this->category_id = $e->category_id;
        $this->device_brand_model = $e->device_brand_model;
        $this->problem = $e->problem;
        $this->service_mode = $e->service_mode === 'offsite' ? 'offsite' : 'onsite';
        $this->address = $e->address;
        $this->pincode = $e->pincode;
        $this->scheduled_at = $e->preferred_at ? date('Y-m-d\TH:i', $e->preferred_at) : null;
    }
}
