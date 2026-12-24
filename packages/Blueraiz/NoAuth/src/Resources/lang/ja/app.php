<?php

return [
    'login' => [
        'or' => 'または',
        'button' => 'NoAuth でサインイン',
    ],

    'errors' => [
        'failed' => 'NoAuth でサインインできませんでした。もう一度お試しいただくか、管理者にお問い合わせください。',
        'denied' => 'サインインがキャンセルされました。',
        'expired' => 'サインインに時間がかかりすぎたか、別のウィンドウで開始されました。もう一度お試しください。',
        'email-unverified' => 'NoAuth アカウントに確認済みのメールアドレスがありません。NoAuth で確認してから、もう一度お試しください。',
        'no-account' => 'お使いのメールアドレスの CRM アカウントがありません。管理者に追加を依頼してください。',
        'already-linked' => 'お使いの CRM アカウントは既に別の NoAuth アカウントにリンクされています。管理者にお問い合わせください。',
        'wrong-organization' => 'お使いの NoAuth アカウントは、この CRM の組織に属していません。',
        'unknown-organization' => 'お使いの NoAuth の組織はまだこの CRM を利用していません。管理者に追加を依頼してください。',
        'organization-inactive' => 'お使いの組織はこの CRM で無効になっています。管理者にお問い合わせください。',
        'password-login-disabled' => 'NoAuth でサインインしてください。メールアドレスとパスワードによるサインインは無効です。',
    ],
];
