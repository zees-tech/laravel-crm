<?php

namespace Blueraiz\Hub\Http\Controllers;

use Blueraiz\Hub\Hub;
use Blueraiz\Integrati\VerificationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

/**
 * The events the hub delivers to the CRM. Each is verified against the CRM's subscription secrets,
 * handled once (Integrati delivers at least once), and handed to the listeners of
 * `integrati.event`. A listener that fails makes the hub try again later.
 */
class EventController extends Controller
{
    public function __construct(protected Hub $hub) {}

    public function __invoke(Request $request): Response
    {
        abort_unless($this->hub->isConfigured(), 404);

        try {
            $event = $this->hub->app()->verifyDelivery(Hub::EVENTS_PATH, $request->headers->all(), $request->getContent());
        } catch (VerificationException $e) {
            Log::warning('Refused an Integrati delivery: '.$e->getMessage());

            return response('', 401);
        }

        if (! is_string($event['id'] ?? null) || ! is_string($event['type'] ?? null)) {
            return response('', 400);
        }

        /**
         * The record of the event and its handling are saved together: if a listener fails, the
         * event is not recorded, and the hub's next attempt handles it again.
         */
        DB::transaction(function () use ($event) {
            $new = DB::table('integrati_received_events')->insertOrIgnore([
                'source' => substr((string) ($event['source'] ?? ''), 0, 64),
                'event_id' => substr($event['id'], 0, 191),
                'type' => substr($event['type'], 0, 191),
                'received_at' => now(),
            ]);

            if ($new) {
                Event::dispatch('integrati.event', [$event]);
            }
        });

        return response()->noContent();
    }
}
