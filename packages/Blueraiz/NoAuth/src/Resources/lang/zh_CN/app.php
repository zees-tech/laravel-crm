<?php

return [
    'login' => [
        'or' => '或',
        'button' => '使用 NoAuth 登录',
    ],

    'errors' => [
        'failed' => '无法使用 NoAuth 登录。请重试，或联系管理员。',
        'denied' => '登录已取消。',
        'expired' => '登录耗时过长，或是在其他窗口中发起的。请重试。',
        'email-unverified' => '您的 NoAuth 账户没有已验证的电子邮件地址。请先在 NoAuth 中验证，然后重试。',
        'no-account' => '没有与您的电子邮件地址对应的 CRM 账户。请联系管理员为您添加。',
        'already-linked' => '您的 CRM 账户已关联到另一个 NoAuth 账户。请联系管理员。',
        'wrong-organization' => '您的 NoAuth 账户不属于此 CRM 所在的组织。',
        'unknown-organization' => '您的 NoAuth 组织尚未使用此 CRM。请联系管理员添加。',
        'organization-inactive' => '您的组织已在此 CRM 中停用。请联系管理员。',
        'password-login-disabled' => '请使用 NoAuth 登录。电子邮件和密码登录已关闭。',
    ],
];
