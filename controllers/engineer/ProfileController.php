<?php

namespace app\controllers\engineer;

use app\models\ServiceCategory;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

class ProfileController extends Controller
{
    public $layout = 'engineer';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                    'matchCallback' => function () {
                        return Yii::$app->user->identity->isEngineer();
                    },
                ]],
            ],
        ];
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'user' => Yii::$app->user->identity,
            'categories' => ServiceCategory::options(),
        ]);
    }
}
