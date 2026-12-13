<?php

namespace App\Support;

/** Escapes text and turns *asterisks* into italics, the way the timeline script does. */
class Rich
{
    public static function html(?string $s): string
    {
        $h = preg_replace('/\*([^\s*](?:[^*]*[^\s*])?)\*/', '<em>$1</em>', e((string) $s));

        return preg_replace('/==([^=\n](?:[^=]*?[^=\n])?)==/', '<mark>$1</mark>', $h); // ==highlight==
    }
}
