<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Fees\Queries\EntranceFee;
use App\Domain\Members\Queries\MemberTypes;
use App\Domain\Members\Queries\NewMembers;
use App\Domain\Members\VariableSymbols\GenerateSymbol;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\Affiliation;
use App\Models\Enums\AffiliationKind;
use App\Models\Member;
use App\Rules\SinceFounded;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** What a new member is to their operator. Legacy asks the right to add a member only, but for the registration. */
final readonly class NewAffiliationFields
{
    public function __construct(private Affiliation $affiliation) {}

    /**
     * The sequence and the number in it stand side by side, so the type before them fills its row.
     *
     * @param  int  $before  how many fields of one column the group has already
     * @return list<Field>
     */
    public function basic(int $before = 0): array
    {
        $types = app(MemberTypes::class)->toChoose(App::getLocale());
        $default = app(Settings::class)->int('default_member_type');

        $kind = $this->kind();
        $type = Field::select('type')->options($types)->default(isset($types[$default]) ? $default : Affiliation::REGULAR)
            ->rules(['required', Rule::in(array_keys($types))]);
        $sequence = app(Settings::class)->bool('member_sequence_numbers_enabled')
            ? SequenceFields::of($this->affiliation, 'sequence_id', 'sequence_number', "operators/{$this->affiliation->operator_id}/sequence-number")
            : [];

        return [
            ...$kind,
            $sequence !== [] && ($before + count($kind)) % 2 === 0 ? $type->span(Span::Full) : $type,
            ...$sequence,
        ];
    }

    /** @return list<Field> none while the tenant keeps no money */
    public function account(): array
    {
        if (! Gate::allows('createAccount', Member::class)) {
            return [];
        }

        $fee = app(EntranceFee::class)->today($this->affiliation->operator_id);

        return [
            ...$this->symbol(),
            $this->money('entrance_fee', $fee),
            $this->money('debt_payment_rate', $fee),
        ];
    }

    /** @return list<Field> */
    public function additional(): array
    {
        $entered = Field::date('entrance_date')->default(now()->toDateString())
            ->rules(['required', 'date_format:Y-m-d', 'before_or_equal:today', new SinceFounded($this->affiliation)]);

        return Gate::allows('createRegistration', Member::class)
            ? [$entered, Field::checkbox('registration')->span(Span::Full)->rules(['boolean'])]
            : [$entered];
    }

    /** @return list<Field> asked only where people are affiliated with several operators */
    private function kind(): array
    {
        return count(app(NewMembers::class)->offered()) < 2 ? [] : [
            Field::select('kind')->options([
                AffiliationKind::Member->value => (string) __('members.kinds.member'),
                AffiliationKind::Customer->value => (string) __('members.kinds.customer'),
            ])->default($this->affiliation->kind->value)->rules(['required', Rule::enum(AffiliationKind::class)]),
        ];
    }

    /** @return list<Field> */
    private function symbol(): array
    {
        $symbol = Field::text('variable_symbol')->withoutSpaces()->rules([
            'required', 'string', 'regex:/^[0-9]{1,10}$/',
            Rule::unique('variable_symbols', 'variable_symbol')->where('operator_id', $this->affiliation->operator_id),
        ]);

        return app(GenerateSymbol::class)->generator() === null ? [$symbol] : [
            Field::checkbox('generate_variable_symbol')->default(true)->rules(['boolean']),
            $symbol->enabledWhen(When::field('generate_variable_symbol')->notEquals(true)),
        ];
    }

    private function money(string $name, float $default): Field
    {
        return Field::number($name)->default($default)->rules(['nullable', 'decimal:0,2', 'min:0', 'max:9999999']);
    }
}
