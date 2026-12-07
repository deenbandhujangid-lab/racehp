<?php

namespace app\services;

use app\helpers\H;
use app\models\ServiceJob;
use Yii;
use yii\helpers\Url;

/**
 * Ready-made WhatsApp messages for the customer.
 *
 * Nothing is sent by the system. The Super Admin or the engineer presses a button,
 * WhatsApp opens on the phone / computer with the message already written, and they press Send.
 */
class CustomerMessage
{
    /** Message about what is happening with the job right now. */
    public static function update(ServiceJob $job): ?string
    {
        $e = $job->engineer;
        $engineer = $e ? "Engineer {$e->name}" . ($e->mobile ? " (mobile {$e->mobile})" : '') : 'Our engineer';
        $lines = [
            'needs_assignment' => 'Your service request is registered. We will assign an engineer soon.',
            'assigned' => $e ? self::engineerLine($job) : null,
            'accepted' => "$engineer has accepted your job and will start soon.",
            'on_the_way' => "$engineer is on the way to you.",
            'reached_customer' => ($e ? "Engineer {$e->name}" : 'Our engineer') . ' has reached your location.',
            'work_started' => 'The engineer has started the work.',
            'device_received' => 'We have received your device at the shop.',
            'diagnosis_started' => 'The engineer has started checking your device.',
            'work_in_progress' => 'The repair work on your device is in progress.',
            'on_hold' => 'The work is on hold for now. We will update you soon.',
            'work_resumed' => 'The work has started again.',
            'work_completed' => 'The work is completed. Thank you!',
            'revisit_required' => 'One more visit is needed to finish the work. We will contact you.',
            'completed' => 'Your service job is completed and closed. Thank you for choosing us!',
            'cancelled' => 'Your service job has been cancelled. Please contact us if you need any help.',
        ];
        $line = $lines[$job->status] ?? null;
        return $line ? self::wrap($job, $line) : null;
    }

    /** The assigned engineer's name and mobile number. */
    public static function engineer(ServiceJob $job): ?string
    {
        return $job->engineer ? self::wrap($job, self::engineerLine($job)) : null;
    }

    /** Invoice number, total and the link to the invoice. */
    public static function invoice(ServiceJob $job): ?string
    {
        if (!$job->invoice_no) {
            return null;
        }
        $line = "Your invoice {$job->invoice_no} is ready. Total amount: Rs. " . number_format($job->grandTotal(), 2) . '.';
        if (Yii::$app instanceof \yii\web\Application) {
            $line .= "\nView invoice: " . Url::to(['/site/invoice', 'token' => $job->invoice_token], true);
        }
        return self::wrap($job, $line);
    }

    /**
     * Every message that makes sense for the job now, for the Super Admin's job page.
     * @return array[] each: title, text, url (opens WhatsApp with the text)
     */
    public static function all(ServiceJob $job): array
    {
        $list = [];
        $add = function ($title, $text) use (&$list, $job) {
            if ($text) {
                $list[] = ['title' => $title, 'text' => $text, 'url' => self::url($job, $text)];
            }
        };
        $add('Job update: ' . $job->statusLabel(), self::update($job));
        if (!$job->isFinished() && $job->status !== 'assigned') {
            $add('Engineer details', self::engineer($job));
        }
        $add('Invoice', self::invoice($job));
        return $list;
    }

    /** Link that opens WhatsApp for the customer's number with the text already written. */
    public static function url(ServiceJob $job, ?string $text): ?string
    {
        return $text ? H::waUrl($job->customer->mobile, $text) : null;
    }

    private static function engineerLine(ServiceJob $job): string
    {
        $e = $job->engineer;
        $line = "Your engineer is {$e->name}" . ($e->mobile ? ", mobile {$e->mobile}" : '') . '.';
        if ($job->scheduled_at) {
            $line .= ' Planned time: ' . H::dt($job->scheduled_at) . '.';
        }
        return $line . ($job->service_mode === 'onsite'
            ? ' The engineer will call you before the visit.'
            : ' You can call the engineer for any update on your device.');
    }

    private static function wrap(ServiceJob $job, string $line): string
    {
        return "Hello {$job->customer->name}, update on your service job {$job->job_no}:\n$line\n\n- " . Yii::$app->name;
    }
}
