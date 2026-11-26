<?php

namespace app\controllers;

use app\models\JobAttachment;
use app\models\ServiceJob;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Shows uploaded photos. Files are stored outside the web folder, so every
 * view goes through this permission check.
 */
class FileController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
        ];
    }

    public function actionView($id)
    {
        $file = JobAttachment::findOne((int) $id);
        $user = Yii::$app->user->identity;

        if (!$file || !is_file($file->fullPath()) || !$this->canSee($file, $user)) {
            // Same answer for "missing" and "not allowed", so ids cannot be guessed.
            throw new NotFoundHttpException('File not found.');
        }
        return Yii::$app->response->sendFile($file->fullPath(), $file->original_name, [
            'mimeType' => $file->mime_type,
            'inline' => true,
        ]);
    }

    private function canSee(JobAttachment $file, $user)
    {
        if ($user->isAdmin()) {
            return true;
        }
        // Engineer: only photos of a job assigned to this engineer.
        $q = ServiceJob::find()->where(['engineer_id' => $user->id]);
        if ($file->job_id) {
            $q->andWhere(['id' => $file->job_id]);
        } else {
            $q->andWhere(['enquiry_id' => $file->enquiry_id]);
        }
        return $q->exists();
    }
}
