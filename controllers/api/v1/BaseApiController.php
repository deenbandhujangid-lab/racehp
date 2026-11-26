<?php

namespace app\controllers\api\v1;

use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Base of the REST API. Answers are always JSON:
 *   success: {"success": true,  "data": ...}
 *   error:   {"success": false, "message": "...", "errors": {...}}
 */
abstract class BaseApiController extends Controller
{
    public $enableCsrfValidation = false; // the API uses a token, not cookies

    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->user->enableSession = false;
        Yii::$app->user->loginUrl = null;
        return parent::beforeAction($action);
    }

    protected function ok($data = null, $message = null)
    {
        return array_filter(['success' => true, 'message' => $message, 'data' => $data], function ($v) {
            return $v !== null;
        });
    }

    protected function error($message, $code = 422, $errors = null)
    {
        Yii::$app->response->statusCode = $code;
        return array_filter(['success' => false, 'message' => $message, 'errors' => $errors], function ($v) {
            return $v !== null;
        });
    }

    protected function body($name, $default = null)
    {
        return Yii::$app->request->getBodyParam($name, $default);
    }
}
