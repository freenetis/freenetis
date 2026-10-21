<?php

declare(strict_types=1);

namespace App\Ui\Grid\Views;

use App\Models\GridView;
use Illuminate\Database\Eloquent\Builder;

/**
 * Který uložený pohled se na grid použije, když si čtenář nevybral.
 *
 * Pořadí: **koncept** téhož uživatele (poslední stav, který si nastavil),
 * pak jeho **výchozí** pohled, pak výchozí pohled organizace. Dvě úrovně
 * výchozího pohledu řeší, že dnes je výchozí filtr společný pro všechny
 * (kapitola 5.2.4).
 */
final class GridViews
{
    public static function applying(string $gridId, ?int $userId): ?GridView
    {
        return self::draftOf($gridId, $userId)
            ?? self::defaultOf($gridId, $userId)
            ?? self::organisationDefault($gridId);
    }

    public static function draftOf(string $gridId, ?int $userId): ?GridView
    {
        if ($userId === null) {
            return null;
        }

        return self::owned($gridId, $userId)->where('kind', ViewKind::Draft->value)->first();
    }

    public static function defaultOf(string $gridId, ?int $userId): ?GridView
    {
        if ($userId === null) {
            return null;
        }

        return self::owned($gridId, $userId)->where('is_default', true)->first();
    }

    public static function organisationDefault(string $gridId): ?GridView
    {
        return GridView::query()
            ->where('grid_id', $gridId)
            ->whereNull('user_id')
            ->where('is_org_default', true)
            ->first();
    }

    /** @return Builder<GridView> */
    private static function owned(string $gridId, int $userId): Builder
    {
        return GridView::query()->where('grid_id', $gridId)->where('user_id', $userId);
    }
}
