<?php

namespace app\models;

use yii\helpers\Html;

/**
 * All job statuses and the allowed order of work (SRS 7.4 and 7.5).
 */
class Status
{
    const LABELS = [
        'needs_assignment' => 'Needs Assignment',
        'assigned' => 'Assigned',
        'accepted' => 'Accepted',
        // onsite
        'on_the_way' => 'On The Way',
        'reached_customer' => 'Reached Customer',
        'work_started' => 'Work Started',
        // offsite
        'device_received' => 'Device Received',
        'diagnosis_started' => 'Diagnosis Started',
        'work_in_progress' => 'Work In Progress',
        // both
        'on_hold' => 'Work On Hold',
        'work_resumed' => 'Work Resumed',
        'work_completed' => 'Work Completed',
        'revisit_required' => 'Revisit Required',
        // set by Super Admin
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    const ONSITE_NEXT = [
        'accepted' => ['on_the_way'],
        'on_the_way' => ['reached_customer'],
        'reached_customer' => ['work_started'],
        'work_started' => ['on_hold'],
        'on_hold' => ['work_resumed'],
        'work_resumed' => ['on_hold'],
        'revisit_required' => ['on_the_way'],
    ];

    const OFFSITE_NEXT = [
        'accepted' => ['device_received'],
        'device_received' => ['diagnosis_started'],
        'diagnosis_started' => ['work_in_progress'],
        'work_in_progress' => ['on_hold'],
        'on_hold' => ['work_resumed'],
        'work_resumed' => ['on_hold'],
        'revisit_required' => ['work_in_progress'],
    ];

    /** Engineer can open the completion form from these statuses. */
    const CAN_COMPLETE = ['work_started', 'work_in_progress', 'work_resumed'];

    /** Engineer is working on the job. */
    const IN_PROGRESS = [
        'on_the_way', 'reached_customer', 'work_started', 'device_received', 'diagnosis_started',
        'work_in_progress', 'on_hold', 'work_resumed', 'revisit_required',
    ];

    const FINISHED = ['completed', 'cancelled'];

    const COLORS = [
        'needs_assignment' => 'danger',
        'assigned' => 'warning',
        'accepted' => 'info',
        'on_hold' => 'secondary',
        'work_completed' => 'success',
        'revisit_required' => 'danger',
        'completed' => 'success',
        'cancelled' => 'secondary',
        // enquiry statuses
        'new' => 'danger',
        'contacted' => 'info',
        'converted' => 'success',
        'not_interested' => 'secondary',
    ];

    public static function label($status)
    {
        return self::LABELS[$status] ?? ucwords(str_replace('_', ' ', (string) $status));
    }

    public static function next($mode, $status)
    {
        $map = $mode === 'onsite' ? self::ONSITE_NEXT : self::OFFSITE_NEXT;
        return $map[$status] ?? [];
    }

    public static function badge($status, $label = null)
    {
        $color = self::COLORS[$status] ?? 'primary';
        return Html::tag('span', Html::encode($label ?? self::label($status)), [
            'class' => "badge rounded-pill text-bg-$color",
        ]);
    }
}
