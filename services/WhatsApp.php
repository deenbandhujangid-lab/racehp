<?php

namespace app\services;

use app\models\WhatsappLog;
use Yii;

/**
 * Sends WhatsApp messages to customers with the official WhatsApp Cloud API (Meta).
 * The keys are in config/params.php under "whatsapp".
 *
 * Every message is saved in whatsapp_logs. Sending never throws an error,
 * so a WhatsApp problem can never stop the engineer's work.
 */
class WhatsApp
{
    /**
     * @param string $mobile 10 digit Indian mobile number
     * @param string $name   customer name
     * @param string $jobNo  job number
     * @param string $update one line of text, for example "Our engineer is on the way."
     */
    public static function notify($mobile, $name, $jobNo, $update, $jobId = null)
    {
        $text = "Hello $name, update on your service job $jobNo: $update - " . Yii::$app->name;
        $log = new WhatsappLog([
            'job_id' => $jobId,
            'mobile' => $mobile,
            'message' => $text,
            'status' => 'not_set_up',
        ]);

        try {
            $cfg = Yii::$app->params['whatsapp'] ?? [];
            if (!empty($cfg['enabled']) && !empty($cfg['token']) && !empty($cfg['phoneNumberId'])) {
                $error = self::call($cfg, $mobile, $text, [$name, $jobNo, $update]);
                $log->status = $error === null ? 'sent' : 'failed';
                $log->error = $error === null ? null : mb_substr($error, 0, 250);
            }
            $log->save(false);
        } catch (\Throwable $e) {
            Yii::error('WhatsApp: ' . $e->getMessage(), __METHOD__);
        }
    }

    /**
     * Plain reply to a customer who has just written to the shop on WhatsApp (auto reply).
     * @param string $from number as WhatsApp gives it, for example 919876543210
     * @return bool true when WhatsApp accepted the message
     */
    public static function reply($from, $text)
    {
        $log = new WhatsappLog(['mobile' => mb_substr((string) $from, 0, 15), 'message' => $text, 'status' => 'not_set_up']);
        try {
            $cfg = Yii::$app->params['whatsapp'] ?? [];
            if (!empty($cfg['enabled']) && !empty($cfg['token']) && !empty($cfg['phoneNumberId'])) {
                $error = self::call($cfg, $from, $text, []);
                $log->status = $error === null ? 'sent' : 'failed';
                $log->error = $error === null ? null : mb_substr($error, 0, 250);
            }
            $log->save(false);
        } catch (\Throwable $e) {
            Yii::error('WhatsApp: ' . $e->getMessage(), __METHOD__);
        }
        return $log->status === 'sent';
    }

    /** @return string|null error text, or null when the message was accepted */
    private static function call(array $cfg, $mobile, $text, array $templateValues)
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);
        $to = strlen($digits) > 10 ? $digits : '91' . $digits; // 10 digits = Indian number
        $payload = ['messaging_product' => 'whatsapp', 'to' => $to];

        if (!empty($cfg['template']) && $templateValues) {
            // Approved template with 3 values: {{1}} name, {{2}} job number, {{3}} update text.
            $parameters = [];
            foreach ($templateValues as $value) {
                $parameters[] = ['type' => 'text', 'text' => trim(preg_replace('/\s+/', ' ', (string) $value))];
            }
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $cfg['template'],
                'language' => ['code' => $cfg['templateLang'] ?? 'en'],
                'components' => [['type' => 'body', 'parameters' => $parameters]],
            ];
        } else {
            // Plain text reaches the customer only if they messaged the shop in the last 24 hours.
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $text];
        }

        $url = 'https://graph.facebook.com/' . ($cfg['apiVersion'] ?? 'v21.0') . '/' . $cfg['phoneNumberId'] . '/messages';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $cfg['token'], 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return 'Could not connect: ' . $curlError;
        }
        if ($code >= 200 && $code < 300) {
            return null;
        }
        $json = json_decode($body, true);
        return $json['error']['message'] ?? "HTTP $code";
    }
}
