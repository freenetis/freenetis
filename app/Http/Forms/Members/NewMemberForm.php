<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Members\Queries\NewMembers;
use App\Http\Forms\Addresses\AddressFields;
use App\Http\Forms\Contacts\ContactFields;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Http\Forms\Users\UserFields;
use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Member;
use App\Rules\FreeContact;
use Illuminate\Support\Facades\Gate;
use LogicException;

/** Legacy `Members_Controller::add`: the member, the main user and what the member is to the operator in one form. */
final class NewMemberForm extends Form
{
    protected string $translations = 'members';

    public function submit(): array
    {
        $operator = $this->affiliation()?->operator_id;

        return ['method' => 'POST', 'uri' => $operator === null ? 'members' : 'members?operator='.$operator];
    }

    protected function chooseOperator(): array
    {
        return app(NewMembers::class)->toChoose($this->draft());
    }

    protected function schema(): array
    {
        $affiliation = $this->affiliation();
        $membership = $affiliation instanceof Affiliation ? new NewAffiliationFields($affiliation) : null;

        return array_values(array_filter([
            Group::make('basic')->fields(...UserFields::name(), ...$membership?->basic(count(UserFields::name())) ?? [], ...$this->organization()),
            Group::make('login')->fields(...UserFields::login()),
            ...$this->addresses(),
            Group::make('contact')->fields(
                ...ContactFields::phone(['required', new FreeContact(Contact::PHONE, 'phone_country_id')]),
                ...[Field::email('email')->texts('contacts.email')->rules(['nullable', 'string', 'max:255', 'email:rfc,filter', new FreeContact(Contact::EMAIL)])],
            ),
            Group::make('account')->fields(...$membership?->account() ?? []),
            Group::make('additional')->fields(
                UserFields::birthday(),
                ...$membership?->additional() ?? [],
                ...[Field::textarea('comment')->rules(['nullable', 'string', 'max:250'])],
            ),
        ], static fn (Group $group): bool => $group->fieldList() !== []));
    }

    /** @return list<Field> */
    private function organization(): array
    {
        $identifier = Gate::allows('createOrganizationIdentifier', Member::class)
            ? Field::text('organization_identifier')->withoutSpaces()->rules(['nullable', 'string', 'min:3', 'max:20'])
                ->fillFrom('ares-subjects', (string) __('members.ares.button'), [
                    'organization_identifier' => 'organization_identifier',
                    'name' => 'organization_name',
                    'town_id' => 'town_id',
                ], [['organization_identifier'], ['name', 'town_id']], [
                    'organization_name' => 'organization_name',
                    'organization_identifier' => 'organization_identifier',
                    ...Gate::allows('createVatOrganizationIdentifier', Member::class) ? ['vat_organization_identifier' => 'vat_organization_identifier'] : [],
                    'name' => 'name',
                    'surname' => 'surname',
                    ...$this->address()->fills(),
                ])
            : null;

        return array_values(array_filter([
            Field::text('organization_name')->span(Span::Full)->rules(['nullable', 'string', 'max:100']),
            $identifier,
            Gate::allows('createVatOrganizationIdentifier', Member::class)
                ? Field::text('vat_organization_identifier')->withoutSpaces()->rules(['nullable', 'string', 'min:3', 'max:30']) : null,
        ]));
    }

    /** @return list<Group> */
    private function addresses(): array
    {
        $differs = When::field('domicile_use')->equals(true);
        $point = $this->address();
        $domicile = new AddressFields(null, $this->mayBeIncomplete(), MemberForm::DOMICILE, $differs);

        return MemberAddresses::groups($point, $domicile, $differs, differing: false);
    }

    private function address(): AddressFields
    {
        return new AddressFields(null, $this->mayBeIncomplete());
    }

    private function mayBeIncomplete(): bool
    {
        return Gate::allows('createIncomplete', AddressPoint::class);
    }

    private function affiliation(): ?Affiliation
    {
        return $this->draft()->affiliations->first();
    }

    private function draft(): Member
    {
        return $this->model instanceof Member && ! $this->model->exists
            ? $this->model
            : throw new LogicException('The form adds a member that is not stored yet.');
    }
}
