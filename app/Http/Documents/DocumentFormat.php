<?php

declare(strict_types=1);

namespace App\Http\Documents;

use Illuminate\Http\Response;

/** What a document is issued as. */
enum DocumentFormat: string
{
    case Pdf = 'pdf';
    case Html = 'html';

    /** Shown by the browser, kept nowhere on the way: a document holds personal data. */
    public function respond(string $content, string $name): Response
    {
        return new Response($content, 200, [
            'Content-Type' => $this === self::Pdf ? 'application/pdf' : 'text/html; charset=utf-8',
            'Content-Disposition' => "inline; filename=\"{$name}.{$this->value}\"",
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => $this === self::Pdf
                ? "frame-ancestors 'self'"
                : "sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
