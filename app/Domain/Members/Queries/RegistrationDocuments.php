<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Contacts\Queries\ContactTypes;
use App\Domain\Members\RegistrationDocument;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\BankAccount;
use App\Models\Contact;
use App\Models\Member;
use App\Models\Subnet;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** The application for membership: the operator, the member, and of the people of the member only the main user. */
final readonly class RegistrationDocuments
{
    private const array OTHER_CONTACTS = [Contact::ICQ, Contact::JABBER, Contact::SKYPE, Contact::MSN];

    public function __construct(private Modules $modules, private Settings $settings, private ContactTypes $types) {}

    public function of(Affiliation $affiliation, string $locale): RegistrationDocument
    {
        $member = Member::query()->with('mainUser')->findOrFail($affiliation->member_id)->loadAddresses();
        $operator = Member::query()->whereRelation('operator', 'operators.id', $affiliation->operator_id)->firstOrFail()->loadAddresses();
        $hasFinance = $this->modules->enabled(Module::Finance);
        $hasNetworks = $this->modules->enabled(Module::Networks);
        $contacts = $this->contacts($member->mainUser);
        $types = $this->types->all($locale);

        return new RegistrationDocument(
            operator: $operator,
            member: $member,
            entranceDate: $affiliation->entrance_date,
            bankAccount: $hasFinance ? $this->bankAccount($affiliation->operator_id) : null,
            symbols: $hasFinance ? $this->symbols($affiliation) : null,
            email: $this->values($contacts->where('type', Contact::EMAIL)->sortBy('id'))[0] ?? null,
            phones: $this->values(
                $contacts->where('type', Contact::PHONE),
                static fn (Contact $phone): string => (string) $phone->countries->first()?->country_code,
            ),
            otherContacts: $this->values(
                $contacts->whereIn('type', self::OTHER_CONTACTS),
                static fn (Contact $contact): string => ($types[$contact->type] ?? '').': ',
            ),
            subnets: $hasNetworks ? $this->subnets($member->mainUser) : null,
            engineers: $hasNetworks ? $this->engineers($member) : null,
        );
    }

    /** The account the settings choose where it is the operator's, else the operator's first; empty when there is none. */
    private function bankAccount(int $operator): string
    {
        $chosen = $this->settings->string('export_header_bank_account');
        $accounts = BankAccount::query()->where('operator_id', $operator)->orderBy('id')->get();
        $account = $accounts->first(static fn (BankAccount $account): bool => (string) $account->id === $chosen) ?? $accounts->first();

        return $account instanceof BankAccount ? "{$account->account_nr}/{$account->bank_nr}" : '';
    }

    /** @return list<string> */
    private function symbols(Affiliation $affiliation): array
    {
        $account = $affiliation->creditAccount()->first();

        return $account instanceof Account ? $this->texts($account->variableSymbols()->orderBy('id')->pluck('variable_symbol')) : [];
    }

    /** @return Collection<int, Contact> */
    private function contacts(?User $user): Collection
    {
        return Contact::query()
            ->whereHas('users', static fn (Builder $holder): Builder => $holder->whereKey($user?->id))
            ->where('value', '<>', '')
            ->with('countries')
            ->orderBy('type')->orderBy('value')->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Contact>  $contacts
     * @param  (Closure(Contact): string)|null  $prefix
     * @return list<string>
     */
    private function values(Collection $contacts, ?Closure $prefix = null): array
    {
        $values = [];

        foreach ($contacts as $contact) {
            $value = $contact->getAttribute('value');
            $values[] = ($prefix instanceof Closure ? $prefix($contact) : '').(is_string($value) ? $value : '');
        }

        return $values;
    }

    /** @return list<string> */
    private function subnets(?User $user): array
    {
        if (! $user instanceof User) {
            return [];
        }

        return $this->texts(Subnet::query()
            ->whereHas('ipAddresses.iface.device', static fn (Builder $device): Builder => $device->where('user_id', $user->id))
            ->orderBy('name')->orderBy('id')
            ->pluck('name'));
    }

    /** @return list<string> the surnames, of who has left too, or that of who added the member where no device has an engineer */
    private function engineers(Member $member): array
    {
        $owner = $member->mainUser;
        $surnames = $owner instanceof User ? $this->texts(User::withTrashed()
            ->whereHas('deviceEngineers.device', static fn (Builder $device): Builder => $device->where('user_id', $owner->id))
            ->orderBy('surname')->orderBy('id')
            ->pluck('surname')) : [];

        return $surnames !== [] ? $surnames : $this->texts($member->user()->withTrashed()->pluck('surname'));
    }

    /**
     * @param  iterable<mixed>  $values
     * @return list<string>
     */
    private function texts(iterable $values): array
    {
        $texts = [];

        foreach ($values as $value) {
            if (is_scalar($value) && (string) $value !== '') {
                $texts[] = (string) $value;
            }
        }

        return $texts;
    }
}
