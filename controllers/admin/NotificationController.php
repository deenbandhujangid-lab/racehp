<?php

namespace app\controllers\admin;

use app\models\Notification;

class NotificationController extends BaseController
{
    /**
     * Called by the panel every few seconds: unread count + alerts newer than "after".
     * This is how a new enquiry shows up without reloading the page.
     */
    public function actionPoll($after = 0)
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $userId = $this->admin()->id;
        $new = [];
        $rows = Notification::find()->where(['user_id' => $userId])->andWhere(['>', 'id', (int) $after])
            ->orderBy('id')->limit(10)->all();
        foreach ($rows as $n) {
            $new[] = ['id' => (int) $n->id, 'title' => $n->title, 'url' => \app\helpers\H::notifUrl($n->url)];
        }
        return ['unread' => Notification::unreadCount($userId), 'new' => $new];
    }

    /** Shows the alerts and marks them as read. */
    public function actionIndex()
    {
        $userId = $this->admin()->id;
        $items = Notification::find()->where(['user_id' => $userId])->orderBy(['id' => SORT_DESC])->limit(50)->all();
        Notification::updateAll(['is_read' => 1], ['user_id' => $userId, 'is_read' => 0]);

        return $this->render('index', ['items' => $items]);
    }
}
