<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Domain\Operators\Queries\OperatorsRead;
use Illuminate\Support\Facades\App;

/** A listing that says whose member somebody is, where there are several operators to tell apart. */
trait TellsOperators
{
    private ?OperatorsRead $operators = null;

    private function tellsOperators(): bool
    {
        return $this->operators()->severalInATenant();
    }

    /** @return list<string> the line of a card on a phone */
    private function operatorLine(): array
    {
        return $this->tellsOperators() ? ['operator'] : [];
    }

    private function operators(): OperatorsRead
    {
        return $this->operators ??= App::make(OperatorsRead::class);
    }
}
