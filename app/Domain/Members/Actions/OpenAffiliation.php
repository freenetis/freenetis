<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Members\VariableSymbols\GenerateSymbol;
use App\Domain\Members\VariableSymbols\SymbolGenerator;
use App\Models\Affiliation;
use App\Models\Member;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;

/** Affiliates a member with an operator and opens the credit account the affiliation is paid from. Runs in the transaction of its caller. */
final readonly class OpenAffiliation
{
    /** @var list<string> */
    private const array COLUMNS = [
        'kind', 'type', 'sequence_id', 'sequence_number', 'entrance_date', 'entrance_fee', 'debt_payment_rate', 'registration',
    ];

    public function __construct(private GenerateSymbol $symbols, private OpenCreditAccount $accounts, private Modules $modules) {}

    /**
     * @param  Affiliation  $affiliation  not saved yet, says the operator
     * @param  array<string, mixed>  $values
     */
    public function handle(Member $member, Affiliation $affiliation, array $values): Affiliation
    {
        $affiliation->fill(array_filter(
            array_intersect_key($values, array_flip(self::COLUMNS)),
            static fn (mixed $value): bool => $value !== null,
        ));
        $affiliation->member_id = $member->id;
        $affiliation->save();

        $surname = $values['surname'] ?? null;
        $name = $values['name'] ?? null;
        $account = $this->accounts->handle(
            $affiliation,
            ($values['organization_name'] ?? null) === null && is_string($surname) && is_string($name) ? "{$surname} {$name}" : $member->name,
        );

        if ($this->modules->enabled(Module::Finance)) {
            $account->variableSymbols()->create(['variable_symbol' => $this->symbol($member, $affiliation, $values)]);
        }

        return $affiliation;
    }

    /** @param  array<string, mixed>  $values */
    private function symbol(Member $member, Affiliation $affiliation, array $values): string
    {
        $given = $values['variable_symbol'] ?? null;
        $generator = $this->symbols->generator();

        return $generator instanceof SymbolGenerator && ! is_scalar($given)
            ? $this->symbols->handle($generator, $member, $affiliation->operator_id)
            : (is_scalar($given) ? (string) $given : '');
    }
}
