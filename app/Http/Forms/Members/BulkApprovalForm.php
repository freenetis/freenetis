<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use App\Models\Enums\SequenceKind;
use App\Models\Operator;
use App\Models\Sequence;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/** Legacy `members/approve_multiple_applicants`: the operator with the picked applicants loaded as its affiliations. */
final class BulkApprovalForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => 'approvals?affiliations='.implode(',', $this->operator()->affiliations->modelKeys())];
    }

    public function version(): ?string
    {
        return null;
    }

    public function describe(): array
    {
        $described = parent::describe();
        $described['groups'][0]['description'] = implode("\n", $this->notes());

        return $described;
    }

    protected function schema(): array
    {
        $first = $this->operator()->affiliations->first() ?? throw new LogicException('Nobody was picked.');
        /** @var array<int, string> $sequences */
        $sequences = app(Settings::class)->bool('member_sequence_numbers_enabled') ? Sequence::query()
            ->where('operator_id', $this->operator()->id)->where('type', SequenceKind::Member)->where('active', true)
            ->orderBy('name')->pluck('name', 'id')->all() : [];

        $without = $this->operator()->affiliations->reject(static fn (Affiliation $one): bool => $one->registration);
        $group = Group::make('approval');

        if ($without->isNotEmpty()) {
            $group->notice((string) __('memberships.bulk.without_registration', ['names' => $this->names($without->all())]));
        }

        return [
            $group->fields(
                ApprovalForm::entranceDate($first),
                ...$sequences === [] ? [] : [
                    Field::select('sequence_id')->texts('members.sequence_id')->stored(null)->options($sequences)
                        ->rules(['nullable', Rule::in(array_keys($sequences))]),
                ],
            ),
        ];
    }

    /** @return list<string> */
    private function notes(): array
    {
        $applicants = $this->operator()->affiliations;
        $owing = $applicants->filter(static fn (Affiliation $one): bool => $one->applicant_connected_from !== null
            && Gate::allows('chargeAdditionalPayment', $one));

        return array_values(array_filter([
            __('memberships.bulk.selected', ['count' => $applicants->count(), 'names' => $this->names($applicants->all())]),
            app(Modules::class)->enabled(Module::Finance) ? __('memberships.bulk.symbols') : null,
            $owing->isEmpty() ? null : __('memberships.bulk.payment', ['names' => $this->names($owing->all())]),
        ], is_string(...)));
    }

    /** @param  array<Affiliation>  $affiliations */
    private function names(array $affiliations): string
    {
        return implode(', ', array_map(static fn (Affiliation $one): string => $one->member->name ?? '', $affiliations));
    }

    private function operator(): Operator
    {
        return $this->model instanceof Operator ? $this->model : throw new LogicException('The form approves applicants of one operator.');
    }
}
