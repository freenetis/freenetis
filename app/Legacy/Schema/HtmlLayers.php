<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** How many times the legacy app may have escaped a text for HTML. */
enum HtmlLayers
{
    /** Escaped once: `&amp;lt;` is somebody's written `&lt;`. */
    case One;

    /** Escaped again by every edit, because the form printed the stored value and escaped what came back. */
    case Many;

    public function decode(string $text): string
    {
        do {
            $escaped = $text;
            $text = htmlspecialchars_decode($escaped, ENT_QUOTES | ENT_HTML401);
        } while ($this === self::Many && $text !== $escaped);

        return $text;
    }
}
