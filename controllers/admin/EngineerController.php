<?php

namespace app\controllers\admin;

use app\models\AuditLog;
use app\models\EngineerForm;
use app\models\ServiceCategory;
use app\models\User;
use Yii;
use yii\web\NotFoundHttpException;

class EngineerController extends BaseController
{
    protected $postOnly = ['toggle'];

    public function actionIndex()
    {
        return $this->render('index', [
            'engineers' => User::find()->with('profile', 'activeJobs')
                ->where(['role' => 'engineer'])->orderBy(['is_active' => SORT_DESC, 'name' => SORT_ASC])->all(),
            'categories' => ServiceCategory::options(),
            // engineer id => how many parts the engineer has in hand
            'partsInHand' => \app\models\EngineerPart::find()->select('SUM(qty)')->where(['>', 'qty', 0])
                ->groupBy('engineer_id')->indexBy('engineer_id')->column(),
        ]);
    }

    public function actionCreate()
    {
        return $this->form(new EngineerForm());
    }

    public function actionUpdate($id)
    {
        return $this->form(new EngineerForm($this->find($id)));
    }

    /** Quick Active / Inactive switch. An inactive engineer cannot log in. */
    public function actionToggle($id)
    {
        $user = $this->find($id);
        $user->is_active = $user->is_active ? 0 : 1;
        if (!$user->is_active) {
            $user->access_token = null; // also logs the mobile app out
        }
        $user->save(false);
        AuditLog::add($user->is_active ? 'engineer_activated' : 'engineer_deactivated', 'user', $user->id, $user->name);
        $this->ok($user->name . ($user->is_active ? ' is now active.' : ' is now inactive and cannot log in.'));
        return $this->redirect(['index']);
    }

    private function form(EngineerForm $form)
    {
        if ($form->load(Yii::$app->request->post())) {
            $form->skills = (array) ($form->skills ?: []);
            if ($form->save()) {
                $this->ok('Engineer saved.');
                return $this->redirect(['index']);
            }
        }
        return $this->render('form', ['model' => $form, 'categories' => ServiceCategory::options()]);
    }

    private function find($id)
    {
        $user = User::findOne(['id' => (int) $id, 'role' => 'engineer']);
        if (!$user) {
            throw new NotFoundHttpException('Engineer not found.');
        }
        return $user;
    }
}
