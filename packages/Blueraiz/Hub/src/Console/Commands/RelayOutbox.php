<?php

namespace Blueraiz\Hub\Console\Commands;

use Blueraiz\Hub\Hub;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RelayOutbox extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'integrati:relay';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send the CRM events waiting in the outbox to the Integrati hub';

    /**
     * How long received event ids are kept, to recognise a repeated delivery.
     */
    protected const RECEIVED_RETENTION_DAYS = 30;

    public function handle(Hub $hub): int
    {
        if (! $hub->isConfigured()) {
            return self::SUCCESS;
        }

        $outbox = $hub->outbox();

        $sent = 0;

        do {
            $sent += $batch = $outbox->relayPending($hub->client());
        } while ($batch === 50);

        DB::table('integrati_received_events')
            ->where('received_at', '<', now()->subDays(self::RECEIVED_RETENTION_DAYS))
            ->delete();

        if ($sent) {
            $this->info("Sent {$sent} events to Integrati.");
        }

        return self::SUCCESS;
    }
}
