<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    // API de integração do Uwata (identidade e vínculos). Token com escopos users:read e relationships:read.
    'uwata' => [
        'url' => env('UWATA_API_URL'),
        'token' => env('UWATA_API_TOKEN'),
        'timeout' => (int) env('UWATA_API_TIMEOUT', 5),
        // Login com Uwata (OAuth 2, authorization code com PKCE; D8). Cliente registrado no Uwata por `php artisan oauth:client`.
        'oauth' => [
            'client_id' => env('UWATA_OAUTH_CLIENT_ID'),
            'client_secret' => env('UWATA_OAUTH_CLIENT_SECRET'),
        ],
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    // Gateway de pagamento (D9). Driver vazio desliga o webhook. A credencial é só do ambiente.
    'pagamento' => [
        'driver' => env('PAGAMENTO_DRIVER'),
        'segredo' => env('PAGAMENTO_WEBHOOK_SEGREDO'),
    ],

    // Asaas (D17). Sandbox por padrão; a chave é só do ambiente.
    'asaas' => [
        'url' => env('ASAAS_URL', 'https://api-sandbox.asaas.com'),
        'key' => env('ASAAS_API_KEY'),
    ],

    // Landing de vendas: link de agenda da reunião (Cal.com, Calendly, Google Agenda). Sem ele, o botão leva ao contato do Uwata.
    'agenda' => [
        'url' => env('AGENDA_URL'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
