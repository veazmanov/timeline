<?php

namespace App\Support;

/** Escapes text and turns *asterisks* into italics, the way the timeline script does. */
class Rich
{
    public static function html(?string $s): string
    {
        return preg_replace('/\*([^\s*](?:[^*]*[^\s*])?)\*/', '<em>$1</em>', e((string) $s));
    }
}
