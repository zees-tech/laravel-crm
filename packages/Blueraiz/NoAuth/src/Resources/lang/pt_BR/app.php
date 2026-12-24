<?php

return [
    'login' => [
        'or' => 'ou',
        'button' => 'Entrar com NoAuth',
    ],

    'errors' => [
        'failed' => 'Não foi possível entrar com o NoAuth. Tente novamente ou fale com o administrador.',
        'denied' => 'A entrada foi cancelada.',
        'expired' => 'A entrada demorou demais ou foi iniciada em outra janela. Tente novamente.',
        'email-unverified' => 'Sua conta do NoAuth não tem um e-mail verificado. Verifique-o no NoAuth e tente novamente.',
        'no-account' => 'Não existe conta no CRM para o seu e-mail. Peça ao administrador para adicionar você.',
        'already-linked' => 'Sua conta do CRM já está vinculada a outra conta do NoAuth. Fale com o administrador.',
        'wrong-organization' => 'Sua conta do NoAuth não faz parte da organização deste CRM.',
        'unknown-organization' => 'Sua organização do NoAuth ainda não usa este CRM. Peça ao seu administrador para adicioná-la.',
        'organization-inactive' => 'Sua organização está desativada neste CRM. Entre em contato com o seu administrador.',
        'password-login-disabled' => 'Entre com o NoAuth. A entrada com e-mail e senha está desativada.',
    ],
];
