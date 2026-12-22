<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record of the accounts of one operator. Unless told whose it is, it belongs to the operator of the record it
 * hangs on; the keys of the database refuse one that hangs on records of two.
 *
 * @property int $operator_id
 */
trait BelongsToOperator
{
    /** @return list<string> the relations whose record says the operator, the first that is there wins */
    protected function operatorFrom(): array
    {
        return [];
    }

    public static function bootBelongsToOperator(): void
    {
        static::creating(static function (self $record): void {
            foreach ($record->getAttribute('operator_id') === null ? $record->operatorFrom() : [] as $relation) {
                $owner = $record->getRelationValue($relation);

                if ($owner instanceof Model) {
                    $record->setAttribute('operator_id', $owner->getAttribute('operator_id'));

                    return;
                }
            }
        });
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
