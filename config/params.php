<?php

return [
    // Shop details shown on the website. Change these to the real shop details.
    'shopName' => 'Racehp Service Center',
    'shopPhone' => '',
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Racehp Service Center',

    // Uploaded photos are kept outside the public web folder.
    'uploadPath' => '@app/uploads',
    'uploadMaxSize' => 5 * 1024 * 1024,
    'uploadExtensions' => ['jpg', 'jpeg', 'png', 'webp'],
    'uploadMaxFiles' => 5,

    // Automatic WhatsApp messages to the customer (official WhatsApp Cloud API by Meta).
    // Fill the keys and set enabled => true. Until then messages are only saved in the job page.
    'whatsapp' => [
        'enabled' => false,
        'token' => '',          // permanent access token
        'phoneNumberId' => '',  // "Phone number ID" from the Meta dashboard
        // Approved template with 3 values in the body: {{1}} customer name, {{2}} job number, {{3}} update.
        // Example body: "Hello {{1}}, update on your service job {{2}}: {{3}}"
        'template' => '',
        'templateLang' => 'en',
        'apiVersion' => 'v21.0',

        // Auto reply when a customer writes "Hi" to the shop number.
        // In the Meta dashboard set the webhook address to https://<site>/whatsapp/webhook,
        // use the same verify token as here and subscribe to "messages".
        'verifyToken' => '',    // any secret word you choose
        'appSecret' => '',      // "App secret" from the Meta dashboard (recommended)
    ],
];
