<?php

namespace app\controllers\admin;

use app\models\AuditLog;
use app\models\Setting;
use app\models\SettingForm;
use Yii;

/**
 * Minimum charges, shop WhatsApp number and invoice details.
 */
class SettingController extends BaseController
{
    public function actionIndex()
    {
        $form = new SettingForm();
        foreach ($form->attributes() as $name) {
            $form->$name = Setting::get($name, $form->$name);
        }

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            foreach ($form->getAttributes() as $name => $value) {
                Setting::set($name, $value);
            }
            AuditLog::add('settings_saved', 'setting', null, "onsite {$form->onsite_min_charge}, offsite {$form->offsite_min_charge}");
            $this->ok('Settings saved.');
            return $this->refresh();
        }
        return $this->render('index', ['model' => $form]);
    }
}
