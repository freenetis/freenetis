<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Fees\Queries\AdditionalPayment;
use App\Domain\Members\VariableSymbols\GenerateSymbol;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\Affiliation;
use App\Models\VariableSymbol;
use App\Rules\SinceFounded;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/** Legacy `members/approve_applicant`: what an applicant becomes a member with. */
final class ApprovalForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => "affiliations/{$this->affiliation()->id}/approval"];
    }

    /** It edits no stored value the reader saw before; who was approved meanwhile is refused. */
    public function version(): ?string
    {
        return null;
    }

    public function describe(): array
    {
        $described = parent::describe();

        foreach ($described['groups'] as $index => $group) {
            if ($group['name'] === 'additional_payment' && $this->affiliation()->applicant_connected_from === null) {
                $described['groups'][$index]['description'] = __('memberships.payment_unknown');
            }
        }

        return $described;
    }

    protected function schema(): array
    {
        $affiliation = $this->affiliation();
        $member = $affiliation->member;

        return array_values(array_filter([
            Group::make('approval')->fields(
                self::entranceDate($affiliation)->span(Span::Full),
                ...app(Settings::class)->bool('member_sequence_numbers_enabled')
                    ? SequenceFields::of($affiliation, 'sequence_id', 'sequence_number', "affiliations/{$affiliation->id}/sequence-number") : [],
                ...Gate::allows('assignSymbol', $affiliation) ? $this->symbol($affiliation) : [],
                ...Gate::allows('editRegistration', $affiliation)
                    ? [Field::checkbox('registration')->texts('members.registration')->span(Span::Full)->rules(['boolean'])] : [],
                ...$member !== null && Gate::allows('editComment', $member)
                    ? [Field::textarea('comment')->texts('members.comment')->stored($member->comment)->rules(['nullable', 'string', 'max:250'])] : [],
            ),
            Group::make('additional_payment')->fields(...Gate::allows('chargeAdditionalPayment', $affiliation) ? $this->payment($affiliation) : []),
        ], static fn (Group $group): bool => $group->fieldList() !== []));
    }

    public static function entranceDate(Affiliation $affiliation): Field
    {
        return Field::date('entrance_date')->texts('members.entrance_date')->stored(now()->toDateString())
            ->rules(['required', 'date_format:Y-m-d', 'before_or_equal:today', new SinceFounded($affiliation)]);
    }

    /** @return list<Field> an applicant may have a symbol already; another is added beside it */
    private function symbol(Affiliation $affiliation): array
    {
        $account = $affiliation->creditAccount()->first();
        $symbol = Field::text('variable_symbol')->texts('members.variable_symbol')->stored(null)->withoutSpaces()->rules([
            'nullable', 'string', 'regex:/^[0-9]{1,10}$/',
            Rule::unique('variable_symbols', 'variable_symbol')->where('operator_id', $affiliation->operator_id)
                ->whereNot('account_id', $account->id ?? 0),
        ]);

        return app(GenerateSymbol::class)->generator() === null ? [$symbol] : [
            Field::checkbox('generate_variable_symbol')->texts('members.generate_variable_symbol')
                ->stored($account === null || VariableSymbol::query()->where('account_id', $account->id)->doesntExist())
                ->rules(['boolean']),
            $symbol->enabledWhen(When::field('generate_variable_symbol')->notEquals(true)),
        ];
    }

    /** @return list<Field> */
    private function payment(Affiliation $affiliation): array
    {
        $isKnown = $affiliation->applicant_connected_from !== null;
        $amount = Field::number('additional_payment')
            ->stored((float) app(AdditionalPayment::class)->of($affiliation, CarbonImmutable::today()))
            ->enabledWhen(When::field('allow_additional_payment')->equals(true))
            ->rules(['required', 'decimal:0,2', 'min:0', 'max:9999999']);

        return [
            Field::checkbox('allow_additional_payment')->stored($isKnown)->span(Span::Full)->rules(['boolean']),
            $isKnown ? $amount->deriveFrom("affiliations/{$affiliation->id}/additional-payment", ['entrance_date' => 'entrance_date']) : $amount,
        ];
    }

    private function affiliation(): Affiliation
    {
        return $this->model instanceof Affiliation ? $this->model : throw new LogicException('The form approves an application.');
    }
}
