<?php

namespace app\models;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $url
 * @property int $is_read
 * @property int $created_at
 */
class Notification extends BaseRecord
{
    public static function tableName()
    {
        return 'notifications';
    }

    public static function send($userId, $title, $url = null)
    {
        $title = trim(preg_replace('/\s+/', ' ', (string) $title));
        (new static(['user_id' => $userId, 'title' => mb_substr($title, 0, 250), 'url' => $url]))->save(false);
    }

    public static function toAdmins($title, $url = null)
    {
        foreach (User::admins() as $admin) {
            static::send($admin->id, $title, $url);
        }
    }

    public static function unreadCount($userId)
    {
        return (int) static::find()->where(['user_id' => $userId, 'is_read' => 0])->count();
    }
}
