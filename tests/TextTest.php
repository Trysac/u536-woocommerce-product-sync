<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\GatewayException;
use Trysac\WoocommerceProductSync\InputException;
use Trysac\WoocommerceProductSync\SyncException;
use Trysac\WoocommerceProductSync\Text;

/**
 * Tests of Text and the error classes.
 *
 * @internal
 */
final class TextTest extends TestCase
{
    public function testSnippetKeepsShortTextAndCutsLongText(): void
    {
        self::assertSame('abc', Text::snippet('abc'));
        self::assertSame(200, strlen(Text::snippet(str_repeat('x', 500))));
        self::assertSame('ab', Text::snippet('abcdef', 2));
    }

    public function testErrorsCarryStableCodesAndShortMessages(): void
    {
        $base = new SyncException(str_repeat('y', 300));
        self::assertSame('sync_error', $base->errorCode());
        self::assertSame(200, strlen($base->getMessage()));
        self::assertSame('invalid_input', new InputException('x')->errorCode());
        $cause = new \RuntimeException('cause');
        $gateway = new GatewayException('x', 'gateway_error', $cause);
        self::assertSame('gateway_error', $gateway->errorCode());
        self::assertSame($cause, $gateway->getPrevious());
    }
}
