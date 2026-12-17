<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables\Fixtures;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Lets a test say what a table declares, so each case reads with its own
 * columns, filters and actions beside it.
 */
trait DeclaresFromProbe
{
    /** @var (Closure(User, Model|null): list<Column>)|null */
    public static ?Closure $columns = null;

    /** @var (Closure(User, Model|null): list<Filter>)|null */
    public static ?Closure $filters = null;

    /** @var (Closure(User, Model|null): list<Action>)|null */
    public static ?Closure $actions = null;

    public static ?Mobile $card = null;

    public static function forget(): void
    {
        self::$columns = null;
        self::$filters = null;
        self::$actions = null;
        self::$card = null;
    }

    protected function columns(): array
    {
        return self::$columns instanceof Closure
            ? (self::$columns)($this->user, $this->parent)
            : [Column::number('id')->sortable()];
    }

    protected function filters(): array
    {
        return self::$filters instanceof Closure ? (self::$filters)($this->user, $this->parent) : [];
    }

    protected function actions(): array
    {
        return self::$actions instanceof Closure ? (self::$actions)($this->user, $this->parent) : [];
    }

    protected function mobile(): ?Mobile
    {
        return self::$card;
    }
}
