<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Raised by a gateway when a product cannot be read or written.
 */
final class GatewayException extends SyncException
{
    /**
     * Creates a gateway exception.
     *
     * @param string $message description, cut to 200 characters
     * @param string $errorCode stable machine-readable code
     */
    public function __construct(string $message, string $errorCode = 'gateway_error', ?\Throwable $previous = null)
    {
        parent::__construct($message, $errorCode, $previous);
    }
}
