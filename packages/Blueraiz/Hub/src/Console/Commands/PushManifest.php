<?php

namespace Blueraiz\Hub\Console\Commands;

use Blueraiz\Hub\Hub;
use Blueraiz\Integrati\IntegratiException;
use Illuminate\Console\Command;

class PushManifest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'integrati:push';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Describe the CRM to the Integrati hub (its manifest), and fetch what is connected for it';

    public function handle(Hub $hub): int
    {
        if (! $hub->isConfigured()) {
            $this->info('INTEGRATI_URL is not set: the CRM is not connected to Integrati.');

            return self::SUCCESS;
        }

        try {
            $result = $hub->app()->push();
        } catch (IntegratiException $e) {
            $this->error('Integrati refused the manifest: '.$e->getMessage());

            return self::FAILURE;
        }

        $status = $result['status'] ?? 'unknown';

        $this->info($status === 'Registered'
            ? 'The CRM is registered with Integrati'.(($result['changed'] ?? false) ? ', and its manifest changed.' : '.')
            : "Integrati answered {$status}: an admin approves the CRM in the portal (Connections).");

        return self::SUCCESS;
    }
}
