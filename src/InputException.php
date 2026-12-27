<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Raised when a whole input (file, text, JSON document) cannot be read.
 */
final class InputException extends SyncException
{
    /**
     * Creates an input exception.
     *
     * @param string $message description, cut to 200 characters
     * @param string $errorCode stable machine-readable code
     */
    public function __construct(string $message, string $errorCode = 'invalid_input', ?\Throwable $previous = null)
    {
        parent::__construct($message, $errorCode, $previous);
    }
}
