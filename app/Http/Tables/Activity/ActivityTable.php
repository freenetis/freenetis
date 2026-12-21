<?php

declare(strict_types=1);

namespace App\Http\Tables\Activity;

use App\Http\Resources\ActivityRowResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Support\Database\MorphMap;
use Collator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;

/**
 * Legacy `Logs_Controller::show_all`, read from `ActivityOverview`, newest first and the last thirty days unless the
 * reader asks otherwise. A row names the changed fields; their values only where the reader may read the record's
 * history (`ReadableHistories`), which legacy never asked.
 *
 * @extends Table<null>
 */
final class ActivityTable extends Table
{
    protected string $key = 'activities';

    protected string $translations = 'activities';

    protected string $resource = ActivityRowResource::class;

    protected array $defaultSort = ['-created_at', '-id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable()->hiddenByDefault(),
            Column::datetime('created_at')->sortable(),
            Column::text('causer_name')->sortable(by: 'causers.surname')->searchable('causers.surname'),
            Column::text('causer_member')->hideable(),
            Column::badge('event')->options(self::events())->sortable(),
            Column::badge('subject_type')->options(self::subjects())->sortable(),
            Column::number('subject_id')->sortable(),
            Column::text('fields'),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::date('created_at')->default('gte', now()->subDays(30)->toDateString()),
            Filter::text('causer_name')->column('causers.surname'),
            Filter::select('event')->options(self::events())->negatable(),
            Filter::select('subject_type')->options(self::subjects()),
            Filter::number('subject_id'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'subject_type', identifier: 'subject_id')->badges('event')->lines('created_at', 'causer_name', 'fields');
    }

    /** @return array<string, string> every kind of record by its name, its morph alias where none is written */
    public static function subjects(): array
    {
        $subjects = [];

        foreach (array_keys(MorphMap::MODELS) as $alias) {
            $key = "activities.subjects.{$alias}";
            $subjects[$alias] = Lang::has($key) ? (string) __($key) : $alias;
        }

        (new Collator(App::getLocale()))->asort($subjects);

        return $subjects;
    }

    /** @return array<string, string> */
    public static function events(): array
    {
        $events = [];

        foreach (['created', 'updated', 'archived', 'restored', 'deleted'] as $event) {
            $events[$event] = (string) __("activities.events.{$event}");
        }

        return $events;
    }
}
