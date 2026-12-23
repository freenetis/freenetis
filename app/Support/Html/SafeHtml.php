<?php

declare(strict_types=1);

namespace App\Support\Html;

use HTMLPurifier;
use HTMLPurifier_Config;

/** HTML somebody wrote in the settings, for a document: formatted text that runs nothing and loads nothing. */
final class SafeHtml
{
    private ?HTMLPurifier $purifier = null;

    public function clean(string $html): string
    {
        return trim($html) === '' ? '' : $this->purifier()->purify($html);
    }

    private function purifier(): HTMLPurifier
    {
        return $this->purifier ??= new HTMLPurifier(HTMLPurifier_Config::create([
            'Core.Encoding' => 'UTF-8',
            'Cache.DefinitionImpl' => null,
            'HTML.ForbiddenElements' => ['img'],
            'CSS.ForbiddenProperties' => ['background', 'background-image', 'list-style', 'list-style-image'],
            'URI.DisableExternalResources' => true,
            'URI.DisableResources' => true,
        ]));
    }
}
