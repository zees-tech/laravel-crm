<?php

return [
    'login' => [
        'or' => 'o',
        'button' => 'Iniciar sesión con NoAuth',
    ],

    'errors' => [
        'failed' => 'No se pudo iniciar sesión con NoAuth. Inténtalo de nuevo o contacta con tu administrador.',
        'denied' => 'Se canceló el inicio de sesión.',
        'expired' => 'El inicio de sesión tardó demasiado o se inició en otra ventana. Inténtalo de nuevo.',
        'email-unverified' => 'Tu cuenta de NoAuth no tiene un correo electrónico verificado. Verifícalo en NoAuth e inténtalo de nuevo.',
        'no-account' => 'No hay ninguna cuenta del CRM con tu correo electrónico. Pide a tu administrador que te añada.',
        'already-linked' => 'Tu cuenta del CRM ya está vinculada a otra cuenta de NoAuth. Contacta con tu administrador.',
        'wrong-organization' => 'Tu cuenta de NoAuth no pertenece a la organización de este CRM.',
        'unknown-organization' => 'Tu organización de NoAuth todavía no usa este CRM. Pide a tu administrador que la añada.',
        'organization-inactive' => 'Tu organización está desactivada en este CRM. Contacta con tu administrador.',
        'password-login-disabled' => 'Inicia sesión con NoAuth. El inicio de sesión con correo y contraseña está desactivado.',
    ],
];
