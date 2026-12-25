<?php

namespace Blueraiz\Hub\Services;

use Blueraiz\Integrati\IntegratiException;
use Blueraiz\Integrati\Transport;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends the SDK's requests with Laravel's HTTP client, so they can be faked in tests like any other.
 */
class LaravelHttpTransport implements Transport
{
    public function send(string $method, string $url, array $headers, ?string $body, int $timeoutSeconds): array
    {
        try {
            $request = Http::withHeaders($headers)->timeout($timeoutSeconds)->withoutRedirecting();

            if ($body !== null) {
                $request = $request->withBody($body, $headers['Content-Type'] ?? $headers['content-type'] ?? 'application/json');
            }

            $response = $request->send($method, $url);
        } catch (ConnectionException $e) {
            throw new IntegratiException(0, 'Integrati could not be reached', $e->getMessage());
        }

        return ['status' => $response->status(), 'body' => $response->body()];
    }
}
