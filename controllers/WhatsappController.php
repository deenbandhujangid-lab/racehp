<?php

namespace app\controllers;

use app\models\Setting;
use app\models\WhatsappLog;
use app\services\WhatsApp;
use Yii;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\Response;

/**
 * WhatsApp Cloud API calls this address when a customer writes to the shop's number.
 * Webhook address to enter in the Meta dashboard:  https://<site>/whatsapp/webhook
 *
 * When a customer writes (for example "Hi"), an automatic reply with the booking link is sent.
 */
class WhatsappController extends Controller
{
    public $enableCsrfValidation = false; // Meta's server calls this, not a browser form

    /** The same person gets the auto reply only once in this many hours. */
    const REPLY_GAP_HOURS = 6;

    const DEFAULT_REPLY = "Hello! Thank you for contacting {shop}.\nTo book a repair service, please fill this short form:\n{link}\nWe will call you soon.";

    public function actionWebhook()
    {
        $request = Yii::$app->request;
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $cfg = Yii::$app->params['whatsapp'] ?? [];

        // One-time check by Meta when the webhook address is saved in the dashboard.
        if ($request->isGet) {
            $token = (string) $request->get('hub_verify_token');
            if (!empty($cfg['verifyToken']) && hash_equals((string) $cfg['verifyToken'], $token)) {
                return (string) $request->get('hub_challenge');
            }
            $response->statusCode = 403;
            return 'Wrong verify token.';
        }

        $raw = $request->getRawBody();
        // When the app secret is set, only calls really signed by Meta are accepted.
        if (!empty($cfg['appSecret'])) {
            $expected = 'sha256=' . hash_hmac('sha256', $raw, $cfg['appSecret']);
            if (!hash_equals($expected, (string) $request->headers->get('X-Hub-Signature-256'))) {
                $response->statusCode = 403;
                return 'Bad signature.';
            }
        }

        try {
            $data = json_decode($raw, true);
            foreach ((array) ($data['entry'] ?? []) as $entry) {
                foreach ((array) ($entry['changes'] ?? []) as $change) {
                    foreach ((array) ($change['value']['messages'] ?? []) as $message) {
                        $from = preg_replace('/\D/', '', (string) ($message['from'] ?? ''));
                        if ($from !== '') {
                            $this->autoReply($from);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Yii::error('WhatsApp webhook: ' . $e->getMessage(), __METHOD__);
        }
        return 'OK'; // always 200, otherwise Meta sends the same message again and again
    }

    private function autoReply($from)
    {
        $recent = WhatsappLog::find()
            ->where(['mobile' => $from, 'job_id' => null])
            ->andWhere(['>', 'created_at', time() - self::REPLY_GAP_HOURS * 3600])
            ->exists();
        if ($recent) {
            return; // already replied a short time ago
        }
        $text = strtr(Setting::get('wa_auto_reply', self::DEFAULT_REPLY), [
            '{shop}' => Yii::$app->name,
            '{link}' => Url::to(['/site/enquiry'], true),
        ]);
        WhatsApp::reply($from, $text);
    }
}
