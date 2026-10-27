<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Dashboard\DashboardLayout;
use App\Domain\Dashboard\WidgetRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nové rozložení úvodní stránky: widgety v pořadí, v jakém je uživatel
 * chce, a u každého, jestli ho skryl.
 *
 * Povolený je každý widget, který aplikace zná, i když ho uživatel zrovna
 * nevidí — volba platí, až se mu modul nebo oprávnění vrátí.
 */
class UpdateDashboardRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'widgets' => ['present', 'array', 'list'],
            'widgets.*.id' => ['required', 'string', 'distinct', Rule::in(app(WidgetRegistry::class)->ids())],
            'widgets.*.hidden' => ['required', 'boolean'],
        ];
    }

    public function layout(): DashboardLayout
    {
        return DashboardLayout::fromArray(['widgets' => array_map(
            static fn (mixed $widget): array => [
                'id' => data_get($widget, 'id'),
                'hidden' => filter_var(data_get($widget, 'hidden'), FILTER_VALIDATE_BOOLEAN),
            ],
            $this->array('widgets'),
        )]);
    }
}
