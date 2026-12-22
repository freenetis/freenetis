<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Forms\Addresses\AddressFields;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\User;
use App\Rules\UserChoice;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Legacy `Members_Controller::edit` without the membership. A field the reader has no right to is left out, and what
 * is sent for it is dropped.
 */
final class MemberForm extends Form
{
    public const string DOMICILE = 'domicile_';

    protected string $translations = 'members';

    public function submit(): array
    {
        return ['method' => 'PUT', 'uri' => 'members/'.$this->member()->id];
    }

    protected function schema(): array
    {
        return array_values(array_filter([
            Group::make('basic')->fields(...$this->basic()),
            ...$this->may('editAddress') ? $this->addresses() : [],
            Group::make('comment')->fields(...$this->may('editComment')
                ? [Field::textarea('comment')->rules(['nullable', 'string', 'max:250'])]
                : []),
        ], static fn (Group $group): bool => $group->fieldList() !== []));
    }

    /** @return list<Field> */
    private function basic(): array
    {
        return array_values(array_filter([
            $this->may('editName') ? Field::text('name')->span(Span::Full)->rules(['required', 'string', 'max:100']) : null,
            $this->may('editOrganizationIdentifier')
                ? Field::text('organization_identifier')->rules(['nullable', 'string', 'min:3', 'max:20']) : null,
            $this->may('editVatOrganizationIdentifier')
                ? Field::text('vat_organization_identifier')->rules(['nullable', 'string', 'min:3', 'max:30']) : null,
            $this->may('editFoundedOn') ? Field::date('founded_on')
                ->stored($this->member()->operator?->founded_on?->toDateString())->rules(['required', 'date_format:Y-m-d']) : null,
            $this->may('editAddedBy') ? $this->addedBy() : null,
            $this->may('editLocked') ? Field::checkbox('locked')->rules(['boolean']) : null,
        ]));
    }

    private function addedBy(): Field
    {
        $user = $this->member()->user()->withTrashed()->first();

        return Field::select('user_id')
            ->searchVia('users', selected: $user instanceof User ? [$user->id => $user->choiceLabel()] : [])
            ->rules(['nullable', new UserChoice(app(UsersOverview::class), $this->member()->user_id)]);
    }

    /** @return list<Group> */
    private function addresses(): array
    {
        $incomplete = Gate::allows('createIncomplete', AddressPoint::class);
        $differs = When::field('domicile_use')->equals(true);
        $point = new AddressFields($this->member()->addressPoint, $incomplete, beside: $this->member()->domicile);
        $domicile = new AddressFields($this->member()->domicile, $incomplete, self::DOMICILE, $differs, $this->member()->addressPoint);
        $pairs = array_combine(array_values($point->fills()), array_values($domicile->fills()));

        return [
            Group::make('address')->lookup('address-lookup', (string) __('addresses.lookup'), $point->fills())->fields(...$point->fields()),
            Group::make('domicile')
                ->lookup('address-lookup', (string) __('addresses.lookup'), $domicile->fills(), $differs)
                ->swap((string) __('members.swap_addresses'), $pairs, $differs)
                ->fields(
                    Field::checkbox('domicile_use')->span(Span::Full)->stored($this->member()->domicile instanceof AddressPoint)->rules(['boolean']),
                    ...$domicile->fields(),
                ),
        ];
    }

    private function may(string $ability): bool
    {
        return Gate::allows($ability, $this->member());
    }

    private function member(): Member
    {
        return $this->model instanceof Member && $this->model->exists
            ? $this->model
            : throw new LogicException('The form edits a stored member.');
    }
}
