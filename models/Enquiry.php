<?php

namespace app\models;

/**
 * @property int $id
 * @property string $enquiry_no
 * @property int $customer_id
 * @property int $category_id
 * @property string $device_brand_model
 * @property string $problem
 * @property string $service_mode
 * @property string $address
 * @property string $pincode
 * @property int $preferred_at
 * @property string $source
 * @property string $status
 * @property string $admin_notes
 * @property int $created_at
 * @property Customer $customer
 * @property ServiceCategory $category
 * @property ServiceJob $job
 * @property JobAttachment[] $attachments
 */
class Enquiry extends BaseRecord
{
    const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'converted' => 'Converted to Job',
        'not_interested' => 'Not Interested',
        'cancelled' => 'Cancelled',
    ];
    const MODES = ['onsite' => 'Onsite', 'offsite' => 'Offsite / Shop visit', 'not_sure' => 'Not sure'];
    const SOURCES = ['website' => 'Website', 'phone' => 'Phone', 'walk_in' => 'Walk-in'];

    public static function tableName()
    {
        return 'enquiries';
    }

    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

    public function getCategory()
    {
        return $this->hasOne(ServiceCategory::class, ['id' => 'category_id']);
    }

    public function getJob()
    {
        return $this->hasOne(ServiceJob::class, ['enquiry_id' => 'id']);
    }

    public function getAttachments()
    {
        return $this->hasMany(JobAttachment::class, ['enquiry_id' => 'id']);
    }

    public function statusLabel()
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
