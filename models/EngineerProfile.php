<?php

namespace app\models;

/**
 * @property int $user_id
 * @property string $engineer_type
 * @property string $skills
 * @property string $service_area
 * @property string $availability
 */
class EngineerProfile extends BaseRecord
{
    const TYPES = ['onsite' => 'Onsite', 'offsite' => 'Offsite', 'both' => 'Both'];
    const AVAILABILITY = ['available' => 'Available', 'busy' => 'Busy', 'on_leave' => 'On Leave'];

    public static function tableName()
    {
        return 'engineer_profiles';
    }

    public function skillIds()
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->skills))));
    }

    public function canDo($mode)
    {
        return $this->engineer_type === 'both' || $this->engineer_type === $mode;
    }
}
