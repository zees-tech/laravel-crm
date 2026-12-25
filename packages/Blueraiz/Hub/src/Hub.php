<?php

namespace Blueraiz\Hub;

use Blueraiz\Hub\Services\CrmEvents;
use Blueraiz\Hub\Services\LaravelHttpTransport;
use Blueraiz\Integrati\ClientCredentialsTokenSource;
use Blueraiz\Integrati\IntegratiClient;
use Blueraiz\Integrati\Manifest\IntegratiApp;
use Blueraiz\Integrati\Manifest\ManifestBuilder;
use Blueraiz\Integrati\Outbox\PdoOutbox;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The CRM's connection to the Integrati hub, made from config/integrati.php. Off while
 * INTEGRATI_URL is empty: nothing is sent, and deliveries are refused.
 */
class Hub
{
    /**
     * Where the hub delivers the events the CRM subscribes to, relative to the public URL.
     */
    public const EVENTS_PATH = '/integrati/events';

    /**
     * The outbox table, without the connection's prefix.
     */
    public const OUTBOX_TABLE = 'integrati_outbox';

    protected ?IntegratiClient $client = null;

    protected ?IntegratiApp $app = null;

    public function isConfigured(): bool
    {
        return filled(config('integrati.url'));
    }

    public function client(): IntegratiClient
    {
        return $this->client ??= new IntegratiClient(
            config('integrati.url'),
            new ClientCredentialsTokenSource(array_filter([
                'authority' => config('integrati.token_endpoint') ? null : config('integrati.authority'),
                'tokenEndpoint' => config('integrati.token_endpoint'),
                'clientId' => (string) config('integrati.client_id'),
                'clientSecret' => (string) config('integrati.client_secret'),
                'resource' => config('integrati.audience') ?: config('integrati.url'),
                'clientAuthentication' => config('integrati.client_auth') === 'client_secret_basic' ? 'basic' : 'post',
            ], fn ($value) => $value !== null && $value !== ''), new LaravelHttpTransport, Cache::store()),
            new LaravelHttpTransport,
            30,
        );
    }

    /**
     * The CRM as an app of the hub: its manifest, and its secrets, cached in a file the web
     * server's user alone can read.
     */
    public function app(): IntegratiApp
    {
        return $this->app ??= new IntegratiApp($this->client(), $this->manifest(), $this->statusFile());
    }

    public function manifest(): ManifestBuilder
    {
        $manifest = (new ManifestBuilder(config('integrati.app_key'), config('integrati.app_name')))
            ->publicUrl(config('integrati.public_url'))
            ->consumes('blueraiz.noauth.app.#', self::EVENTS_PATH, 'The CRM is turned on or off for a NoAuth organization: its CRM organization is opened or closed.')
            ->consumes('blueraiz.noauth.organization.#', self::EVENTS_PATH, 'NoAuth organizations renamed, suspended, reactivated and deleted: kept in step with the CRM organization.')
            ->consumes('blueraiz.noauth.member.#', self::EVENTS_PATH, 'People joining and leaving NoAuth organizations: CRM users join and leave the CRM organization.');

        return CrmEvents::describe($manifest);
    }

    public function outbox(?Connection $connection = null): PdoOutbox
    {
        $connection ??= DB::connection();

        return new PdoOutbox($connection->getPdo(), $connection->getTablePrefix().self::OUTBOX_TABLE);
    }

    public function statusFile(): string
    {
        return storage_path('framework/integrati-'.config('integrati.app_key').'-status.json');
    }
}
