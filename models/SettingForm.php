<?php

namespace app\models;

use yii\base\Model;

/**
 * Super Admin settings form.
 */
class SettingForm extends Model
{
    public $onsite_min_charge = 0;
    public $offsite_min_charge = 0;
    public $shop_whatsapp;
    public $shop_address;
    public $shop_gstin;
    public $wa_auto_reply = \app\controllers\WhatsappController::DEFAULT_REPLY;

    public function rules()
    {
        return [
            [['shop_whatsapp', 'shop_address', 'shop_gstin', 'wa_auto_reply'], 'trim'],
            ['wa_auto_reply', 'required'],
            ['wa_auto_reply', 'string', 'max' => 1000],
            [['onsite_min_charge', 'offsite_min_charge'], 'required'],
            [['onsite_min_charge', 'offsite_min_charge'], 'number', 'min' => 0, 'max' => 9999999],
            ['shop_whatsapp', 'match', 'pattern' => '/^[6-9]\d{9}$/', 'message' => 'Enter a 10 digit mobile number.'],
            ['shop_address', 'string', 'max' => 500],
            ['shop_gstin', 'string', 'max' => 20],
        ];
    }

    public function attributeLabels()
    {
        return [
            'onsite_min_charge' => 'Onsite minimum charge (₹)',
            'offsite_min_charge' => 'Offsite minimum charge (₹)',
            'shop_whatsapp' => 'Shop WhatsApp number',
            'shop_address' => 'Shop address (printed on the invoice)',
            'shop_gstin' => 'GSTIN (optional, printed on the invoice)',
            'wa_auto_reply' => 'WhatsApp auto reply message',
        ];
    }
}
