<?php

return [
    // Pendaftaran berhasil per alamat IP.
    'max_per_10_minutes' => (int) env('REGISTRATION_MAX_10_MIN', 3),
    'max_per_day' => (int) env('REGISTRATION_MAX_DAY', 10),

    // Form yang dikirim lebih cepat dari ini dianggap bot (detik).
    'min_seconds' => 3,

    // Tolak domain email yang tidak punya server email.
    'check_dns' => (bool) env('REGISTRATION_CHECK_DNS', true),

    // Akun belum terverifikasi tanpa pesanan/ulasan dihapus setelah sekian hari.
    'prune_after_days' => (int) env('REGISTRATION_PRUNE_DAYS', 7),

    'disposable_domains' => [
        '10minutemail.com', '20minutemail.com', '33mail.com', 'burnermail.io', 'dispostable.com', 'dropmail.me',
        'emailondeck.com', 'emailtemporanea.net', 'fakeinbox.com', 'fakemail.net', 'getairmail.com', 'getnada.com',
        'grr.la', 'guerrillamail.biz', 'guerrillamail.com', 'guerrillamail.de', 'guerrillamail.info', 'guerrillamail.net',
        'guerrillamail.org', 'guerrillamailblock.com', 'inboxkitten.com', 'mail-temp.com', 'mail.tm', 'mailcatch.com',
        'maildrop.cc', 'mailinator.com', 'mailnesia.com', 'mailsac.com', 'minuteinbox.com', 'moakt.com', 'mohmal.com',
        'mytemp.email', 'nada.email', 'sharklasers.com', 'spam4.me', 'spamgourmet.com', 'temp-mail.io', 'temp-mail.org',
        'tempail.com', 'tempinbox.com', 'tempmail.com', 'tempmail.dev', 'tempmail.net', 'tempmail.plus', 'tempmailo.com',
        'tempr.email', 'throwawaymail.com', 'trashmail.com', 'trashmail.de', 'trashmail.net', 'yopmail.com', 'yopmail.fr',
        'yopmail.net',
    ],
];
