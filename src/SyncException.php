<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Base class of every error raised by this library.
 */
class SyncException extends \InvalidArgumentException
{
    /**
     * Creates a library exception.
     *
     * @param string $message description, cut to 200 characters
     * @param string $errorCode stable machine-readable code
     */
    public function __construct(string $message, private readonly string $errorCode = 'sync_error', ?\Throwable $previous = null)
    {
        parent::__construct(Text::snippet($message), 0, $previous);
    }

    /**
     * Returns the stable machine-readable code of this error.
     */
    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
