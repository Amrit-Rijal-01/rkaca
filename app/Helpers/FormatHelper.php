<?php

namespace App\Helpers;

class FormatHelper
{
    /**
     * Turn a byte count or an ini-style size ("2M", "8M", "1G") into a readable
     * label such as "2 MB" or "8 MB". Keeps upload limits consistent wherever
     * they are shown, instead of mixing "2 MB" with PHP's raw "8M".
     */
    public static function megabytes(string|int|float|null $size): string
    {
        $bytes = is_numeric($size) ? (int) $size : self::toBytes((string) $size);

        if ($bytes <= 0) {
            return 'unlimited';
        }

        if ($bytes < 1048576) {
            $kb = rtrim(rtrim(number_format($bytes / 1024, 1, '.', ''), '0'), '.');

            return "{$kb} KB";
        }

        if ($bytes >= 1073741824) {
            $gb = rtrim(rtrim(number_format($bytes / 1073741824, 1, '.', ''), '0'), '.');

            return "{$gb} GB";
        }

        $mb = rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.');

        return "{$mb} MB";
    }

    /**
     * Parse a php.ini shorthand size ("8M") into bytes. Mirrors how PHP itself
     * rounds it: K, M and G are 1024-based.
     */
    public static function toBytes(string $size): int
    {
        $size = trim($size);

        if ($size === '' || $size === '0') {
            return 0;
        }

        $value = (float) $size;

        return (int) match (strtolower(substr($size, -1))) {
            'g' => $value * 1073741824,
            'm' => $value * 1048576,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
