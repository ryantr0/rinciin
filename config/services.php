<?php

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'vexahost_wa' => [
        'base_url' => rtrim((string) env('VEXAHOST_WA_URL', 'https://wa.vexahostcloud.my.id'), '/'),
        'api_key' => env('VEXAHOST_WA_API_KEY'),
        'sender_label' => env('VEXAHOST_WA_SENDER', '+62 819-9864-0246'),
        'timeout' => (int) env('VEXAHOST_WA_TIMEOUT', 10),
    ],

    'qris' => [
        'default_gateway' => env('QRIS_GATEWAY', 'manual_static'),
        'expiry_minutes' => (int) env('QRIS_EXPIRY_MINUTES', 15),
        'static_merchant_name' => env('QRIS_STATIC_MERCHANT_NAME', 'RINCIIN'),
        'static_nmid' => env('QRIS_STATIC_NMID', 'ID1026000000001'),
        'static_payload' => env('QRIS_STATIC_PAYLOAD', '00020101021126580014ID.CO.QRIS.WWW0215ID10260000000010303UMI51440014ID.CO.QRIS.WWW0215ID10260000000010303UMI5204581253033605802ID5907RINCIIN6007JAKARTA6105121906304A1B2'),
        'midtrans' => [
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'client_key' => env('MIDTRANS_CLIENT_KEY'),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        ],
        'xendit' => [
            'secret_key' => env('XENDIT_SECRET_KEY'),
            'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        ],
        'mayar' => [
            'api_key' => env('MAYAR_API_KEY'),
            'webhook_token' => env('MAYAR_WEBHOOK_TOKEN'),
            'user_id' => env('MAYAR_USER_ID'),
            'merchant_slug' => env('MAYAR_MERCHANT_SLUG', ''),
            'base_url' => rtrim((string) env('MAYAR_API_URL', 'https://api.mayar.id/hl/v1'), '/'),
            'v2_base_url' => rtrim((string) env('MAYAR_V2_API_URL', 'https://api.mayar.id/hl/v2'), '/'),
            'enable_alfamart' => (bool) env('MAYAR_ENABLE_OUTLET_ALFAMART', false),
        ],
    ],

    'rinciin' => [
        'admin_email' => env('ADMIN_SEED_EMAIL', 'admin@rinciin.com'),
        'admin_password' => env('ADMIN_SEED_PASSWORD', 'RinciinAdmin2026!'),
        'admin_name' => env('ADMIN_SEED_NAME', 'Admin Utama'),
        'admin_require_2fa' => (bool) env('ADMIN_REQUIRE_2FA', false),
        'support_whatsapp' => env('SUPPORT_WHATSAPP', '6281998640246'),
        'support_whatsapp_display' => env('SUPPORT_WHATSAPP_DISPLAY', '+62 819-9864-0246'),
        'community_wa_group_url' => env('RINCIIN_COMMUNITY_WA_GROUP_URL', 'https://chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV?s=hd&p=i&iam=2'),
        'community_facebook_url' => env('RINCIIN_COMMUNITY_FACEBOOK_URL', 'https://web.facebook.com/groups/1118736307859277/?ref=share&mibextid=wwXIfr&rdid=7bSh9ZFDbLpCvvri&share_url=https%3A%2F%2Fweb.facebook.com%2Fshare%2Fg%2F18yFK9ASDh%2F%3Fmibextid%3DwwXIfr%26_rdc%3D1%26_rdr'),
        'seo_default_image' => env('SEO_DEFAULT_IMAGE', '/images/rinciin/rinciin-icon-512.png'),
    ],
];
