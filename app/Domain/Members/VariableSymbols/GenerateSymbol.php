<?php

declare(strict_types=1);

namespace App\Domain\Members\VariableSymbols;

use App\Exceptions\Conflict;
use App\Models\Member;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;

/** The variable symbol of a new membership from the generator the tenant has chosen. */
final readonly class GenerateSymbol
{
    private const string SEED = 'variable_symbol_checksum_generator_seed';

    public function __construct(private Settings $settings) {}

    public function generator(): ?SymbolGenerator
    {
        return SymbolGenerator::tryFrom($this->settings->string('variable_key_generator_id'));
    }

    /**
     * @param  int|null  $account  the account that may have the symbol already
     *
     * @throws Conflict when somebody else of the operator has it
     */
    public function handle(SymbolGenerator $generator, Member $member, int $operator, ?int $account = null): string
    {
        $symbol = $generator->make($member->id, $generator === SymbolGenerator::Checksum ? $this->seed() : 0);

        $taken = VariableSymbol::query()->where('operator_id', $operator)->where('variable_symbol', $symbol)
            ->when($account !== null, static fn ($symbols) => $symbols->where('account_id', '<>', $account));

        if ($taken->exists()) {
            throw new Conflict((string) __('members.generated_symbol_taken', ['symbol' => $symbol]));
        }

        return $symbol;
    }

    private function seed(): int
    {
        $seed = $this->settings->int(self::SEED);

        if ($seed === 0) {
            $seed = random_int(1000, 10_000);
            $this->settings->set(self::SEED, $seed);
        }

        return $seed;
    }
}
