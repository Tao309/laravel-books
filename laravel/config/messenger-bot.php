<?php

use Tao309\MessengerBot\Enums\MessengerPlatform;

return [
    'bots' => [
        'books_vk' => [
            'platform' => MessengerPlatform::Vk->value,
            'enabled' => true,

            'token' => env('VK_API_TOKEN'),
            'secret_key' => env('VK_SECRET_KEY'),
            'confirmation_token' => env('VK_CONFIRMATION_TOKEN'),
            'group_id' => env('VK_GROUP_ID'),
        ],

        'books_telegram' => [
            'platform' => MessengerPlatform::Telegram->value,
            'enabled' => true,

            'token' => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        ],
    ],
];
