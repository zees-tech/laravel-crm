<?php

namespace Blueraiz\NoAuth\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Which CRM sessions belong to which NoAuth session and user, so a backchannel logout from
 * NoAuth can end them. A backchannel request comes from NoAuth's server, not the user's
 * browser, so it carries no session cookie: the session has to be found by NoAuth's sid.
 */
class SessionRegistry
{
    /**
     * As long as a NoAuth session can live.
     */
    protected const TTL = 14 * 24 * 60 * 60;

    /**
     * Sessions kept per user: older ones have long expired.
     */
    protected const MAX_PER_SUBJECT = 50;

    public function remember(string $subject, ?string $sid, string $sessionId): void
    {
        if (filled($sid)) {
            Cache::put($this->sidKey($sid), $sessionId, self::TTL);
        }

        $sessions = Cache::get($this->subjectKey($subject), []);

        $sessions[] = $sessionId;

        Cache::put(
            $this->subjectKey($subject),
            array_slice(array_values(array_unique($sessions)), -self::MAX_PER_SUBJECT),
            self::TTL
        );
    }

    /**
     * End the CRM session started with this NoAuth session. Returns how many were ended.
     */
    public function endBySid(string $sid): int
    {
        $sessionId = Cache::pull($this->sidKey($sid));

        if (! is_string($sessionId)) {
            return 0;
        }

        $this->destroy($sessionId);

        return 1;
    }

    /**
     * End every CRM session of this NoAuth user. Returns how many were ended.
     */
    public function endBySubject(string $subject): int
    {
        $sessions = Cache::pull($this->subjectKey($subject), []);

        foreach ($sessions as $sessionId) {
            $this->destroy($sessionId);
        }

        return count($sessions);
    }

    /**
     * Deleting the stored session signs it out: its next request finds no session and goes
     * to the login page.
     */
    protected function destroy(string $sessionId): void
    {
        app('session')->driver()->getHandler()->destroy($sessionId);
    }

    protected function sidKey(string $sid): string
    {
        return 'noauth.session.sid.'.hash('sha256', $sid);
    }

    protected function subjectKey(string $subject): string
    {
        return 'noauth.session.sub.'.hash('sha256', $subject);
    }
}
