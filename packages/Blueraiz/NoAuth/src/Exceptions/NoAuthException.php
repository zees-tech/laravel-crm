<?php

namespace Blueraiz\NoAuth\Exceptions;

use RuntimeException;
use Throwable;

class NoAuthException extends RuntimeException
{
    /**
     * Create a new exception.
     *
     * The reason names the message shown to the user (noauth::app.errors.<reason>); the
     * exception message is the technical detail, for the log only.
     */
    public function __construct(
        public readonly string $reason,
        string $message = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message ?: $reason, 0, $previous);
    }

    /**
     * A failure the user can do nothing about: NoAuth unreachable, a malformed or forged
     * response. They see a generic message.
     */
    public static function failed(string $message, ?Throwable $previous = null): self
    {
        return new self('failed', $message, $previous);
    }
}
