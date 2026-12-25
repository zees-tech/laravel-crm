<?php

namespace Blueraiz\Hub\Providers;

use Blueraiz\Contact\Models\OrganizationProxy;
use Blueraiz\Contact\Models\PersonProxy;
use Blueraiz\Hub\Console\Commands\PushManifest;
use Blueraiz\Hub\Console\Commands\RelayOutbox;
use Blueraiz\Hub\Hub;
use Blueraiz\Hub\Services\CrmEvents;
use Blueraiz\Lead\Models\LeadProxy;
use Blueraiz\Quote\Models\QuoteProxy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

/**
 * Connects the CRM to the Integrati hub, the way the other BlueRaiz apps are connected: it sends
 * its manifest, publishes its events through an outbox, and receives the NoAuth events it
 * subscribes to. Off while INTEGRATI_URL is empty.
 */
class HubServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/routes.php');

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([PushManifest::class, RelayOutbox::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('integrati:relay')->everyMinute()->withoutOverlapping()->runInBackground();

            /**
             * Sending an unchanged manifest changes nothing: this registers the CRM after a deploy
             * that did not run `integrati:push` itself.
             */
            $schedule->command('integrati:push')->hourly()->withoutOverlapping();
        });

        /**
         * Once every module has registered its models.
         */
        $this->app->booted(fn () => $this->publishModelEvents());
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/integrati.php', 'integrati');

        $this->app->singleton(Hub::class);
    }

    protected function publishModelEvents(): void
    {
        $entities = [
            'lead' => LeadProxy::modelClass(),
            'person' => PersonProxy::modelClass(),
            'company' => OrganizationProxy::modelClass(),
            'quote' => QuoteProxy::modelClass(),
        ];

        foreach ($entities as $entity => $modelClass) {
            foreach (['created', 'updated', 'deleted'] as $action) {
                $modelClass::{$action}(fn (Model $model) => $this->app->make(CrmEvents::class)->{$entity}($model, $action));
            }
        }

        /**
         * A lead created in, or moved to, the won or lost stage, also told as such.
         */
        $wonOrLost = function (Model $lead) {
            if (! $this->app->make(Hub::class)->isConfigured()) {
                return;
            }

            $code = $lead->stage()->value('code');

            if (in_array($code, ['won', 'lost'], true)) {
                $this->app->make(CrmEvents::class)->lead($lead, $code);
            }
        };

        $entities['lead']::created($wonOrLost);

        $entities['lead']::updated(function (Model $lead) use ($wonOrLost) {
            if ($lead->wasChanged('lead_pipeline_stage_id')) {
                $wonOrLost($lead);
            }
        });
    }
}
