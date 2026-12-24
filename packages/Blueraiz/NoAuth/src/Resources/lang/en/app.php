<?php

return [
    'login' => [
        'or' => 'or',
        'button' => 'Sign in with NoAuth',
    ],

    'errors' => [
        'failed' => 'Signing in with NoAuth did not work. Please try again, or contact your administrator.',
        'denied' => 'Sign-in was cancelled.',
        'expired' => 'The sign-in took too long or was started in another window. Please try again.',
        'email-unverified' => 'Your NoAuth account has no verified email address. Verify it in NoAuth, then try again.',
        'no-account' => 'There is no CRM account for your email address. Ask your administrator to add you.',
        'already-linked' => 'Your CRM account is already linked to another NoAuth account. Contact your administrator.',
        'wrong-organization' => 'Your NoAuth account is not part of the organization this CRM belongs to.',
        'unknown-organization' => 'Your NoAuth organization does not use this CRM yet. Ask your administrator to add it.',
        'organization-inactive' => 'Your organization is deactivated in this CRM. Contact your administrator.',
        'password-login-disabled' => 'Sign in with NoAuth. Email and password sign-in is turned off.',
    ],
];
