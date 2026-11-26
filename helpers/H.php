<?php

namespace app\helpers;

use Yii;
use yii\helpers\Url;

/**
 * Small helpers used in the views.
 */
class H
{
    /** UTC timestamp -> Indian date and time text. */
    public static function dt($timestamp, $empty = '-')
    {
        return $timestamp ? Yii::$app->formatter->asDatetime((int) $timestamp, 'php:d M Y, h:i A') : $empty;
    }

    /** Notification link stored as "route:id" -> real URL. */
    public static function notifUrl($stored)
    {
        if (!$stored || strpos($stored, ':') === false) {
            return null;
        }
        [$route, $id] = explode(':', $stored, 2);
        return Url::to(['/' . $route, 'id' => (int) $id]);
    }

    /** WhatsApp chat link for an Indian 10 digit mobile number, with an optional ready message. */
    public static function waUrl($mobile, $text = null)
    {
        $url = 'https://wa.me/91' . preg_replace('/\D/', '', (string) $mobile);
        return $text ? $url . '?text=' . rawurlencode($text) : $url;
    }

    /** Google Maps search link for an address (no API key needed). */
    public static function mapUrl($address, $pincode = null)
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($address . ' ' . $pincode));
    }
}
