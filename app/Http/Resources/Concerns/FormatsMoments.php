<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Config;

/** Every moment goes out as ISO 8601 with the offset of the installation's time zone. */
trait FormatsMoments
{
    protected function moment(?CarbonInterface $moment): ?string
    {
        return $moment?->copy()->setTimezone(Config::string('app.timezone'))->toIso8601String();
    }
}
