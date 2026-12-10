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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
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

    'google-calendar' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'calendar_id' => env('GOOGLE_CALENDAR_ID'),
        // Embed read-only untuk halaman Jadwal Teknisi. Ganti lewat
        // GOOGLE_CALENDAR_EMBED_URL saat kalender asli sudah siap.
        'embed_url' => env(
            'GOOGLE_CALENDAR_EMBED_URL',
            'https://calendar.google.com/calendar/embed?height=600&wkst=1&ctz=Asia%2FJakarta&showPrint=0&title=Schedule%20Engineer&src=NWRkYjg0Njg3ZDBhMDMzYTFlZTM2NTA5NjdlNDI3MGQyMGQzZjcyZDZkN2NjZWM1NjMxMzQzN2JiMTFjYjJkMEBncm91cC5jYWxlbmRhci5nb29nbGUuY29t&color=%237986cb',
        ),
    ],

    /*
    | Google Sheets (Inside Sales): OAuth 2.0 untuk penomoran & rekap
    | quotation. Nilai asli hanya boleh ada di .env, jangan di repo.
    */
    'google_sheets' => [
        'client_id' => env('GOOGLE_SHEETS_CLIENT_ID'),
        'client_secret' => env('GOOGLE_SHEETS_CLIENT_SECRET'),
        // Kosong = service memakai url('/inside-sales/settings/spreadsheets/callback').
        'redirect_uri' => env('GOOGLE_SHEETS_REDIRECT_URI'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_AUTH_CLIENT_ID', env('GOOGLE_CLIENT_ID')),
        'client_secret' => env('GOOGLE_AUTH_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET')),
        'redirect' => env('GOOGLE_AUTH_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
    ],

    // Google Maps / Places (autocomplete lokasi jadwal sales). Dipakai di sisi
    // browser — batasi key-nya di Google Cloud (HTTP referrer + Maps/Places API).
    'google-maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY', env('GOOGLE_API_KEY')),
        'region' => env('GOOGLE_MAPS_REGION', 'id'),
    ],

    'price_request' => [
        'pricing_engineer_email' => env('PRICE_ENGINEER_EMAIL', 'amir@tridayaapp.com'),
    ],

    /*
    | URL template Google Docs untuk laporan survey. Diisi copy-link template
    | Google Docs milik tim (configurable, bukan template id palsu).
    | Bila kosong, tombol "Create Report" memakai halaman buat dokumen Google Docs.
    */
    'survey-report-template' => env('SURVEY_REPORT_TEMPLATE_URL', 'https://docs.google.com/document/create'),

    /*
    | URL template Google Drive untuk dokumen BAST, per perusahaan
    | (MGK / NTI / TPS / WANI). Diisi copy-link template (format .../copy)
    | supaya pengguna membuat salinan sendiri tanpa mengubah template asli.
    | Tautan dibuka apa adanya di tab baru — tanpa Google Drive API.
    | Entry yang kosong tidak ditampilkan di tombol BAST.
    */
    'bast-templates' => [
        'MGK' => env('BAST_TEMPLATE_MGK_URL'),
        'NTI' => env('BAST_TEMPLATE_NTI_URL'),
        'TPS' => env('BAST_TEMPLATE_TPS_URL'),
        'WANI' => env('BAST_TEMPLATE_WANI_URL'),
    ],

];
