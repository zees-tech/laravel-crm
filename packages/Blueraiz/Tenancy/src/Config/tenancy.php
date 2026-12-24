<?php

return [
    /**
     * Create a CRM organization the first time someone signs in with NoAuth for a NoAuth
     * organization the CRM does not know yet. Off: an administrator creates each organization
     * with `php artisan tenancy:create-org`, and sign-ins for any other are refused.
     */
    'auto_create_orgs' => env('TENANCY_AUTO_CREATE_ORGS', false),

    /**
     * Models whose records belong to one organization: queries see only the current
     * organization's records, and new records are saved for it. Each model's table needs an
     * `owner_org_id` column.
     */
    'models' => [],
];
