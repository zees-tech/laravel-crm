<?php

return [
    'login' => [
        'or' => 'veya',
        'button' => 'NoAuth ile giriş yap',
    ],

    'errors' => [
        'failed' => 'NoAuth ile giriş yapılamadı. Lütfen tekrar deneyin veya yöneticinize başvurun.',
        'denied' => 'Giriş iptal edildi.',
        'expired' => 'Giriş çok uzun sürdü veya başka bir pencerede başlatıldı. Lütfen tekrar deneyin.',
        'email-unverified' => 'NoAuth hesabınızda doğrulanmış bir e-posta adresi yok. NoAuth üzerinden doğrulayıp tekrar deneyin.',
        'no-account' => 'E-posta adresinize ait bir CRM hesabı yok. Yöneticinizden sizi eklemesini isteyin.',
        'already-linked' => 'CRM hesabınız zaten başka bir NoAuth hesabına bağlı. Yöneticinize başvurun.',
        'wrong-organization' => 'NoAuth hesabınız bu CRM\'in ait olduğu kuruluşa dahil değil.',
        'unknown-organization' => 'NoAuth kuruluşunuz henüz bu CRM\'i kullanmıyor. Yöneticinizden eklemesini isteyin.',
        'organization-inactive' => 'Kuruluşunuz bu CRM\'de devre dışı bırakıldı. Yöneticinizle iletişime geçin.',
        'password-login-disabled' => 'NoAuth ile giriş yapın. E-posta ve parola ile giriş kapalı.',
    ],
];
