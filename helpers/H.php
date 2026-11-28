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
        $url = 'https://wa.me/91' . substr(preg_replace('/\D/', '', (string) $mobile), -10);
        return $text ? $url . '?text=' . rawurlencode($text) : $url;
    }

    /** Amount in rupees, for example "Rs. 1,250.00". */
    public static function money($amount)
    {
        return '₹' . number_format((float) $amount, 2);
    }

    /** The shop's WhatsApp number for customers (Settings page, or the shop phone). */
    public static function shopWhatsapp()
    {
        return \app\models\Setting::get('shop_whatsapp') ?: (Yii::$app->params['shopPhone'] ?: null);
    }

    /** Google Maps search link for an address (no API key needed). */
    public static function mapUrl($address, $pincode = null)
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($address . ' ' . $pincode));
    }
}
