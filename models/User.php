<?php

namespace app\models;

use Yii;
use yii\web\IdentityInterface;

/**
 * Login account: Super Admin or Engineer.
 *
 * @property int $id
 * @property string $role
 * @property string $name
 * @property string $username
 * @property string $mobile
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property string $access_token
 * @property int $is_active
 * @property EngineerProfile $profile
 * @property ServiceJob[] $activeJobs
 */
class User extends BaseRecord implements IdentityInterface
{
    const ROLE_ADMIN = 'admin';
    const ROLE_ENGINEER = 'engineer';

    public static function tableName()
    {
        return 'users';
    }

    // Inactive users are never returned, so a disabled engineer is logged out at once.
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'is_active' => 1]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!$token) {
            return null;
        }
        return static::findOne(['access_token' => hash('sha256', $token), 'is_active' => 1]);
    }

    /** Login works with the username or the mobile number. */
    public static function findByUsername($username)
    {
        return static::find()
            ->where(['is_active' => 1])
            ->andWhere(['or', ['username' => $username], ['mobile' => $username]])
            ->one();
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey)
    {
        return hash_equals((string) $this->auth_key, (string) $authKey);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
        // A new key logs the user out of other browsers and devices.
        $this->auth_key = Yii::$app->security->generateRandomString();
        $this->access_token = null;
    }

    /** Creates a new mobile-app token. Only its hash is stored. */
    public function issueAccessToken()
    {
        $token = Yii::$app->security->generateRandomString(48);
        $this->updateAttributes(['access_token' => hash('sha256', $token)]);
        return $token;
    }

    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isEngineer()
    {
        return $this->role === self::ROLE_ENGINEER;
    }

    public function getProfile()
    {
        return $this->hasOne(EngineerProfile::class, ['user_id' => 'id']);
    }

    /** Jobs this engineer has in hand right now. */
    public function getActiveJobs()
    {
        return $this->hasMany(ServiceJob::class, ['engineer_id' => 'id'])
            ->andWhere(['not in', 'service_jobs.status', ['work_completed', 'completed', 'cancelled']]);
    }

    public static function admins()
    {
        return static::findAll(['role' => self::ROLE_ADMIN, 'is_active' => 1]);
    }
}
