<?php

declare(strict_types=1);

namespace App\Domain\Activity;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;

/** Attributes the audit log says have changed, never with their value: secrets, hidden and encrypted ones. */
final class ConcealedAttributes
{
    /** @return list<string> */
    public static function of(Model $model): array
    {
        $encrypted = array_keys(array_filter(
            $model->getCasts(),
            static fn (string $cast): bool => str_starts_with($cast, 'encrypted') || str_contains($cast, 'Encrypted'),
        ));

        return array_values(array_unique([...self::secrets(), ...$model->getHidden(), ...$encrypted]));
    }

    /** @return list<string> */
    public static function secrets(): array
    {
        return array_values(array_diff(
            array_filter(Config::array('activitylog.default_except_attributes'), is_string(...)),
            ['created_at', 'updated_at'],
        ));
    }
}
