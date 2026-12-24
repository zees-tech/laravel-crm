<?php

namespace Blueraiz\Tenancy\Console\Commands;

use Blueraiz\Tenancy\Repositories\OwnerOrgRepository;
use Illuminate\Console\Command;

class CreateOwnerOrg extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenancy:create-org
        {name : The organization\'s name}
        {--noauth-org= : Its organization ID in NoAuth, so its people can sign in with NoAuth}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add an organization that uses the CRM';

    public function handle(OwnerOrgRepository $ownerOrgRepository): int
    {
        $noauthOrgId = $this->option('noauth-org') ?: null;

        if ($noauthOrgId && $ownerOrgRepository->findOneByField('noauth_org_id', $noauthOrgId)) {
            $this->error("An organization already has the NoAuth organization ID {$noauthOrgId}.");

            return self::FAILURE;
        }

        $ownerOrg = $ownerOrgRepository->create([
            'name' => $this->argument('name'),
            'noauth_org_id' => $noauthOrgId,
            'status' => 1,
        ]);

        $this->info("Created organization {$ownerOrg->id}: {$ownerOrg->name}.");

        return self::SUCCESS;
    }
}
