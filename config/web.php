<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

// The site is opened as /Racehp/... (the root .htaccess sends requests to /web),
// so "/web" is removed from the links the app creates.
$baseUrl = preg_replace('#/web$#', '', (new \yii\web\Request())->getBaseUrl());

// Secret key that signs the cookies. Every server makes its own key the first time and keeps it in
// runtime/ (not in git, never uploaded), so the key of the live server is not in the code.
$keyFile = dirname(__DIR__) . '/runtime/cookie.key';
if (!is_file($keyFile) && ($handle = @fopen($keyFile, 'x'))) { // "x": only the first visitor makes the file
    fwrite($handle, bin2hex(random_bytes(32)));
    fclose($handle);
}
$cookieKey = trim((string) file_get_contents($keyFile));

$config = [
    'id' => 'racehp-service',
    'name' => $params['shopName'],
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'timeZone' => 'Asia/Kolkata', // display time zone; the database stores UTC timestamps
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'baseUrl' => $baseUrl,
            'cookieValidationKey' => $cookieKey,
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
            ],
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableAutoLogin' => true,
            'loginUrl' => ['site/login'],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'site/index',
                'enquiry' => 'site/enquiry',
                'login' => 'site/login',
                'invoice/<token:[\w-]{20,}>' => 'site/invoice',

                // REST API (for the future Flutter engineer app)
                'GET api/v1/public/services' => 'api/v1/public/services',
                'POST api/v1/public/enquiries' => 'api/v1/public/enquiries',
                'POST api/v1/engineer/login' => 'api/v1/engineer/login',
                'GET api/v1/engineer/my-jobs' => 'api/v1/engineer/my-jobs',
                'GET api/v1/engineer/me' => 'api/v1/engineer/me',
                'GET api/v1/engineer/parts' => 'api/v1/engineer/parts',
                'GET api/v1/engineer/notifications' => 'api/v1/engineer/notifications',
                'GET api/v1/engineer/files/<id:\d+>' => 'api/v1/engineer/file',
                'POST api/v1/engineer/logout' => 'api/v1/engineer/logout',
                'GET api/v1/engineer/jobs/<id:\d+>' => 'api/v1/engineer/job',
                'POST api/v1/engineer/jobs/<id:\d+>/charges' => 'api/v1/engineer/add-charge',
                'POST api/v1/engineer/jobs/<id:\d+>/charges/<charge:\d+>/delete' => 'api/v1/engineer/remove-charge',
                'POST api/v1/engineer/jobs/<id:\d+>/<action:(accept|reject|status|work-log|attachments|complete|invoice|use-part)>'
                    => 'api/v1/engineer/<action>',
            ],
        ],
    ],
    'params' => $params,
];

return $config;
