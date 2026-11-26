<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Super Admin form to add or edit an engineer (login account + profile).
 */
class EngineerForm extends Model
{
    public $name;
    public $mobile;
    public $email;
    public $username;
    public $password;
    public $engineer_type = 'both';
    public $skills = [];
    public $service_area;
    public $availability = 'available';
    public $is_active = 1;

    /** @var User|null */
    private $_user;

    public function __construct(User $user = null, $config = [])
    {
        $this->_user = $user;
        if ($user) {
            $this->setAttributes($user->getAttributes(['name', 'mobile', 'email', 'username', 'is_active']), false);
            $profile = $user->profile;
            if ($profile) {
                $this->engineer_type = $profile->engineer_type;
                $this->skills = $profile->skillIds();
                $this->service_area = $profile->service_area;
                $this->availability = $profile->availability;
            }
        }
        parent::__construct($config);
    }

    public function isNew()
    {
        return $this->_user === null;
    }

    public function rules()
    {
        $id = $this->_user ? $this->_user->id : 0;
        return [
            [['name', 'mobile', 'email', 'username', 'service_area'], 'trim'],
            [['name', 'mobile', 'username', 'engineer_type', 'availability'], 'required'],
            ['password', 'required', 'when' => function () {
                return $this->isNew();
            }, 'enableClientValidation' => false],
            ['password', 'string', 'min' => 6],
            ['name', 'string', 'max' => 100],
            ['mobile', 'match', 'pattern' => '/^[6-9]\d{9}$/', 'message' => 'Enter a 10 digit mobile number.'],
            ['email', 'email'],
            ['username', 'match', 'pattern' => '/^[a-zA-Z0-9_.]{3,50}$/',
                'message' => 'Use 3 to 50 letters, numbers, dot or underscore.'],
            ['username', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'username',
                'filter' => ['<>', 'id', $id], 'message' => 'This username is already used.'],
            ['mobile', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'mobile',
                'filter' => ['<>', 'id', $id], 'message' => 'This mobile number is already used.'],
            ['engineer_type', 'in', 'range' => array_keys(EngineerProfile::TYPES)],
            ['availability', 'in', 'range' => array_keys(EngineerProfile::AVAILABILITY)],
            ['skills', 'each', 'rule' => ['integer']],
            ['service_area', 'string', 'max' => 150],
            ['is_active', 'boolean'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'username' => 'Login username',
            'password' => $this->isNew() ? 'Password' : 'New password (leave empty to keep the old one)',
            'engineer_type' => 'Engineer type',
            'skills' => 'Can repair',
            'service_area' => 'Service area (optional)',
            'is_active' => 'Active (can log in)',
        ];
    }

    public function save()
    {
        if (!$this->validate()) {
            return false;
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            $user = $this->_user ?: new User(['role' => User::ROLE_ENGINEER]);
            $user->name = $this->name;
            $user->mobile = $this->mobile;
            $user->email = $this->email ?: null;
            $user->username = $this->username;
            $user->is_active = (int) $this->is_active;
            if ($this->password) {
                $user->setPassword($this->password);
            }
            $user->save(false);

            $profile = $user->profile ?: new EngineerProfile(['user_id' => $user->id]);
            $profile->engineer_type = $this->engineer_type;
            $profile->skills = implode(',', array_map('intval', (array) $this->skills));
            $profile->service_area = $this->service_area ?: null;
            $profile->availability = $this->availability;
            $profile->save(false);

            AuditLog::add($this->isNew() ? 'engineer_created' : 'engineer_updated', 'user', $user->id, $user->name);
            $tx->commit();
            $this->_user = $user;
            return true;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }
}
