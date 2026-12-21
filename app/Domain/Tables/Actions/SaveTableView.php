<?php

declare(strict_types=1);

namespace App\Domain\Tables\Actions;

use App\Exceptions\Conflict;
use App\Models\TableView;
use App\Models\TableViewDefault;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A listing opens with one public view at most in each tenant, and a view nobody else may see is nobody else's
 * default. A public view is published in the tenant written into.
 */
final readonly class SaveTableView
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  int|null  $defaultFor  the reader who opens the listing with the view from now on
     */
    public function handle(TableView $view, array $attributes, ?int $defaultFor = null): TableView
    {
        try {
            return DB::transaction(static function () use ($view, $attributes, $defaultFor): TableView {
                $view->fill($attributes);

                self::publishedIn($view);

                if ($view->is_public_default && $view->isDirty('is_public_default')) {
                    TableView::query()
                        ->where('table', $view->table)
                        ->where('tenant_id', $view->tenant_id)
                        ->where('is_public_default', true)
                        ->when($view->exists, static fn ($others) => $others->whereKeyNot($view->getKey()))
                        ->get()
                        ->each(static fn (TableView $other): bool => $other->update(['is_public_default' => false]));
                }

                $unpublished = $view->exists && $view->isDirty('is_public') && ! $view->is_public;

                $view->save();

                if ($unpublished) {
                    $view->chosenAsDefault()->where('user_id', '<>', $view->user_id)->delete();
                }

                if ($defaultFor !== null) {
                    self::choose($defaultFor, $view->table, $view->id);
                }

                return $view;
            });
        } catch (UniqueConstraintViolationException $clash) {
            // Somebody saved a view of the same name or made another one the default meanwhile.
            throw new Conflict((string) __(str_contains($clash->getMessage(), 'table_views_one_name') ? 'table_views.name_taken' : 'table_views.conflict'));
        }
    }

    /** A view made public belongs to the tenant written into; an own one to none, and it is nobody's default. */
    private static function publishedIn(TableView $view): void
    {
        if (! $view->is_public) {
            $view->is_public_default = false;
            $view->tenant_id = null;
        } elseif ($view->tenant_id === null) {
            $view->tenant_id = app(Tenancy::class)->writing() ?? throw TenantMissing::forWrite(TableView::class);
        }
    }

    /** One default of a listing per reader, whoever asks at the same time. */
    public static function choose(int $user, string $table, ?int $view): void
    {
        if ($view === null) {
            TableViewDefault::query()->where('user_id', $user)->where('table', $table)->delete();

            return;
        }

        $now = now();

        TableViewDefault::query()->upsert(
            [['user_id' => $user, 'table' => $table, 'table_view_id' => $view, 'created_at' => $now, 'updated_at' => $now]],
            ['user_id', 'table'],
            ['table_view_id', 'updated_at'],
        );
    }
}
