<?php

return [
    'login' => [
        'or' => '또는',
        'button' => 'NoAuth로 로그인',
    ],

    'errors' => [
        'failed' => 'NoAuth로 로그인하지 못했습니다. 다시 시도하거나 관리자에게 문의하세요.',
        'denied' => '로그인이 취소되었습니다.',
        'expired' => '로그인 시간이 너무 오래 걸렸거나 다른 창에서 시작되었습니다. 다시 시도하세요.',
        'email-unverified' => 'NoAuth 계정에 인증된 이메일 주소가 없습니다. NoAuth에서 인증한 후 다시 시도하세요.',
        'no-account' => '이메일 주소에 해당하는 CRM 계정이 없습니다. 관리자에게 추가를 요청하세요.',
        'already-linked' => 'CRM 계정이 이미 다른 NoAuth 계정에 연결되어 있습니다. 관리자에게 문의하세요.',
        'wrong-organization' => 'NoAuth 계정이 이 CRM이 속한 조직에 포함되어 있지 않습니다.',
        'unknown-organization' => 'NoAuth 조직이 아직 이 CRM을 사용하지 않습니다. 관리자에게 추가를 요청하세요.',
        'organization-inactive' => '조직이 이 CRM에서 비활성화되었습니다. 관리자에게 문의하세요.',
        'password-login-disabled' => 'NoAuth로 로그인하세요. 이메일과 비밀번호 로그인은 꺼져 있습니다.',
    ],
];
