<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TRecord of Model
 */
abstract class RecordActions
{
    protected string $translations;

    /** @param  TRecord  $record */
    final public function __construct(
        protected readonly User $user,
        protected readonly Model $record,
    ) {}

    /** @param  TRecord  $record */
    public static function for(User $user, Model $record): static
    {
        return new static($user, $record);
    }

    /** @return list<Action> */
    abstract protected function actions(): array;

    /** @return list<string> the names of the actions that hold for the record */
    public function names(): array
    {
        return array_map(static fn (Action $action): string => $action->name, $this->allowed());
    }

    /** @return list<array<string, mixed>> */
    public function meta(): array
    {
        return array_map(fn (Action $action): array => $action->toMeta(
            Labels::of($this->translations, 'actions', $action->name),
            $action->asksConfirmation() ? Labels::of($this->translations, 'confirm', $action->name) : null,
        ), $this->allowed());
    }

    /** @return list<Action> */
    private function allowed(): array
    {
        return array_values(array_filter(
            $this->actions(),
            fn (Action $action): bool => $action->allows($this->user, $this->record),
        ));
    }
}
