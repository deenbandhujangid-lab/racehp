<?php

namespace app\controllers\admin;

use app\models\User;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 * Every Super Admin page extends this class, so only a Super Admin can open it.
 */
abstract class BaseController extends Controller
{
    public $layout = 'admin';

    /** Actions that change data and must be sent as POST. */
    protected $postOnly = [];

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                    'matchCallback' => function () {
                        return Yii::$app->user->identity->isAdmin();
                    },
                ]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => array_fill_keys($this->postOnly, ['post']),
            ],
        ];
    }

    /** @return User */
    protected function admin()
    {
        return Yii::$app->user->identity;
    }

    protected function ok($message)
    {
        Yii::$app->session->setFlash('success', $message);
    }

    protected function fail($message)
    {
        Yii::$app->session->setFlash('error', $message);
    }
}
