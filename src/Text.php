<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Text helpers used to keep messages short.
 */
final class Text
{
    /**
     * Cuts a text to a maximum number of bytes.
     *
     * @param string $text the text to cut
     * @param int $max the maximum length in bytes
     *
     * @return string the text, at most $max bytes long
     */
    public static function snippet(string $text, int $max = 200): string
    {
        if (strlen($text) <= $max) {
            return $text;
        }

        return substr($text, 0, max(0, $max));
    }
}
