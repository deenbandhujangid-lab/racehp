<?php

namespace app\controllers\engineer;

use app\models\EngineerPart;
use app\models\PartMove;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * Engineer: "My Parts" - the parts the shop gave me and how many I still have.
 */
class PartController extends Controller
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
        $me = Yii::$app->user->id;
        return $this->render('index', [
            'parts' => EngineerPart::inHand($me),
            'moves' => PartMove::find()->with('part', 'job')->where(['engineer_id' => $me])
                ->orderBy(['id' => SORT_DESC])->limit(30)->all(),
        ]);
    }
}
