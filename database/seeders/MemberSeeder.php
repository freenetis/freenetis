<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\SequenceKind;
use App\Models\Enums\UserKind;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Models\MembersWhitelist;
use App\Models\Operator;
use App\Models\PrivateUsersContact;
use App\Models\Sequence;
use App\Models\Street;
use App\Models\Town;
use App\Models\User;
use App\Support\Settings\Settings;
use Database\Factories\Support\Czech;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * The households of a small association: each has a place, a main user who is the member, and that user's contacts.
 *
 * A few differ on purpose: applicants, former members, two interrupted memberships and a member without a user.
 */
class MemberSeeder extends Seeder
{
    use ContinuesSequences;

    /**
     * The member's own name when it is not a person, the main user (name, surname, title), the other users.
     *
     * Every eighth household is an applicant and the one before it a former member; the last has no user.
     *
     * @var list<array{string|null, array{string, string, string|null}, list<array{string, string}>}>
     */
    private const array HOUSEHOLDS = [
        [null, ['Tomáš', 'Marek', null], []],
        [null, ['Jan', 'Novák', null], []],
        [null, ['Petra', 'Svobodová', null], []],
        [null, ['Josef', 'Dvořák', null], []],
        [null, ['Marie', 'Černá', null], [['Pavel', 'Černý'], ['Tereza', 'Černá']]],
        ['Pekárna U Vláry s.r.o.', ['Karel', 'Machala', null], []],
        [null, ['Lukáš', 'Procházka', 'Bc.'], []],
        [null, ['Věra', 'Kučerová', null], []],
        [null, ['Ondřej', 'Veselý', null], [['Lenka', 'Veselá']]],
        [null, ['Miroslav', 'Horák', null], []],
        [null, ['Jana', 'Němcová', 'Mgr.'], []],
        [null, ['Petr', 'Pokorný', 'Ing.'], []],
        [null, ['Eva', 'Marková', null], [['Martin', 'Marek'], ['Aneta', 'Marková']]],
        ['Obec Rokytnice', ['Antonín', 'Šustek', null], []],
        [null, ['Zdeněk', 'Král', null], []],
        [null, ['Ludmila', 'Jelínková', null], []],
        [null, ['Jakub', 'Růžička', null], [['Kateřina', 'Růžičková']]],
        [null, ['Hana', 'Benešová', null], []],
        [null, ['Václav', 'Fiala', null], []],
        [null, ['Alena', 'Sedláčková', 'MUDr.'], []],
        [null, ['Milan', 'Doležal', null], [['Ivana', 'Doležalová'], ['Filip', 'Doležal']]],
        [null, ['Monika', 'Zemanová', null], []],
        [null, ['Radek', 'Kolář', null], []],
        [null, ['František', 'Urban', null], []],
    ];

    /** @var list<string> */
    private const array PRIVATE_CONTACTS = ['Soused, má klíče od půdy', 'Elektrikář', 'Manželka do práce', 'Správce domu', 'Syn'];

    public const string MEMBER_ROLE = 'Člen';

    /** The areas a regular member reads their own records of; chosen here, not taken from a legacy installation. */
    private const array OWN_AREAS = [
        'members.', 'users.', 'ticket_system.ticket.', 'accounts.transfers.', 'variable_symbols.', 'membership_transfers.',
    ];

    /** @var array<string, array{float, float}> latitude and longitude of the middle of each place */
    private const array COORDINATES = [
        'Slavičín' => [49.0880, 17.8735],
        'Brumov' => [49.0925, 18.0228],
        'Bylnice' => [49.0730, 18.0140],
        'Rokytnice' => [49.0667, 17.9100],
        'Slopné' => [49.1500, 17.8500],
        'Hrádek na Vlárské dráze' => [49.1100, 17.8600],
        'Divnice' => [49.1030, 17.9040],
        'Nevšová' => [49.1210, 17.8330],
    ];

    /** @var list<string> */
    private const array VILLAGES = ['Rokytnice', 'Slopné', 'Hrádek na Vlárské dráze', 'Divnice', 'Nevšová', 'Bylnice'];

    private Operator $operator;

    public function run(): void
    {
        $role = Role::findOrCreate(self::MEMBER_ROLE)->syncPermissions(
            Permission::query()->where('name', 'like', '%.view.own')->get()->filter(
                static fn (Permission $permission): bool => Str::startsWith($permission->name, self::OWN_AREAS),
            ),
        );

        app(Settings::class)->set('member_role_id', (int) $role->id);
        app(Settings::class)->set('registration_info', '<p>Žádám o přijetí za <strong>řádného člena</strong> sdružení.</p>');
        app(Settings::class)->set('registration_license', '<p style="text-align: justify;">Prohlašuji, že jsem se seznámil(a) se stanovami sdružení, souhlasím s nimi a zavazuji se je dodržovat.</p>');
        app(Settings::class)->set('default_country', (string) Country::query()->where('country_iso', 'CZE')->firstOrFail()->id);

        $this->operator = Operator::query()->where('member_id', OperatorSeeder::ASSOCIATION)->firstOrFail();
        $affiliations = [];

        foreach (self::HOUSEHOLDS as $index => [$name, $main, $others]) {
            $member = $this->member($index, $name ?? $this->nameOf($main));
            $this->domicile($member, $index);

            // The last member stays without a user: a page has to answer that state too.
            if ($index < count(self::HOUSEHOLDS) - 1) {
                $this->people($member, $main, $others);
            }

            $affiliations[] = $this->affiliation($member, $index);
        }

        $this->fees($affiliations);
        $this->states($affiliations);
    }

    /** @param  array{string, string, string|null}  $person */
    private function nameOf(array $person): string
    {
        return $person[0].' '.$person[1];
    }

    private function member(int $index, string $name): Member
    {
        return Member::factory()->createOne([
            'name' => $name,
            'address_point_id' => $this->place($index)->id,
            'organization_identifier' => str_contains($name, ' s.r.o.') ? '2771'.(1000 + $index) : null,
            'comment' => $index % 8 === 7 ? 'Přípojka zrušena po odstěhování.' : null,
        ]);
    }

    /** Every eighth household only applies and every eighth has left. */
    private function affiliation(Member $member, int $index): Affiliation
    {
        $entered = sprintf('%d-%02d-%02d', 2009 + ($index * 5) % 14, 1 + ($index * 7) % 12, 1 + ($index * 11) % 28);
        $applicant = $index % 8 === 0;
        $former = $index % 8 === 7;

        return Affiliation::factory()->createOne([
            'member_id' => $member->id,
            'operator_id' => $this->operator->id,
            'type' => match (true) {
                $applicant => Affiliation::APPLICANT,
                $former => Affiliation::FORMER,
                default => 2,
            },
            'registration' => ! $applicant,
            'sequence_id' => Sequence::query()->where('type', SequenceKind::Member)->value('id'),
            'sequence_number' => sprintf('A%03d', $index + 1),
            'entrance_date' => $applicant ? null : $entered,
            'entrance_fee' => '1000.00',
            'entrance_fee_left' => $applicant ? '1000.00' : '0.00',
            'entrance_fee_date' => $applicant ? null : $entered,
            'applicant_registration_datetime' => $applicant ? now()->subDays(3 + $index) : null,
            'applicant_connected_from' => $applicant ? now()->subDays(2 + $index)->toDateString() : null,
            'leaving_date' => $former ? now()->subMonths(2 + $index)->toDateString() : null,
        ]);
    }

    /** Every other place is on a street of one of the two towns, the rest are bare house numbers in the villages. */
    private function place(int $index): AddressPoint
    {
        $quarter = $index % 2 === 0
            ? ['Slavičín', 'Brumov'][intdiv($index, 2) % 2]
            : self::VILLAGES[intdiv($index, 2) % count(self::VILLAGES)];

        $town = Town::query()->where('quarter', $quarter)->firstOrFail();
        $street = Street::query()->where('town_id', $town->id)->orderBy('id')->skip(intdiv($index, 4) % 6)->first();

        $point = AddressPoint::factory()->createOne([
            'country_id' => Country::query()->where('country_iso', 'CZE')->value('id'),
            'town_id' => $town->id,
            'street_id' => $street?->id,
            'street_number' => (string) ($street instanceof Street ? 3 + ($index * 37) % 140 : 12 + ($index * 53) % 380),
        ]);

        // Only some places were ever located, so a page has to draw both a map link and its absence.
        if ($index % 3 === 0) {
            [$latitude, $longitude] = self::COORDINATES[$quarter];

            DB::update('update address_points set gps = ST_SetSRID(ST_MakePoint(?, ?), 4326) where id = ?', [
                $longitude + ($index % 7) * 0.0004,
                $latitude + ($index % 5) * 0.0003,
                $point->id,
            ]);
        }

        return $point;
    }

    /** Only some members keep a domicile apart from where they connect - under a fifth of them in production. */
    private function domicile(Member $member, int $index): void
    {
        if ($index % 5 !== 4) {
            return;
        }

        MembersDomicile::factory()->createOne([
            'member_id' => $member->id,
            'address_point_id' => $this->place($index + 3)->id,
        ]);
    }

    /**
     * @param  array{string, string, string|null}  $main
     * @param  list<array{string, string}>  $others
     */
    private function people(Member $member, array $main, array $others): void
    {
        $user = $this->user($member, $main, UserKind::MainUser, [
            'login' => 'clen'.$member->id,
            'password' => Hash::make('heslo-'.$member->id),
        ]);
        $user->assignRole(self::MEMBER_ROLE);
        $this->contacts($user);

        foreach ($others as $position => [$name, $surname]) {
            // The second user of a household is the partner, the third their grown-up child.
            $this->user($member, [$name, $surname, null], UserKind::Other, [
                'birthday' => sprintf('%d-%02d-%02d', ($position === 0 ? 1964 : 2001) + $member->id % 9, 1 + $member->id % 12, 3 + $position * 11),
            ]);
        }
    }

    /**
     * @param  array{string, string, string|null}  $person
     * @param  array<string, mixed>  $attributes
     */
    private function user(Member $member, array $person, UserKind $kind, array $attributes = []): User
    {
        return User::factory()->createOne([
            'member_id' => $member->id,
            'type' => $kind,
            'name' => $person[0],
            'surname' => $person[1],
            'pre_title' => $person[2],
            'login' => Czech::login($person[0], $person[1]),
            'birthday' => sprintf('%d-%02d-%02d', 1952 + ($member->id * 7) % 43, 1 + ($member->id * 5) % 12, 1 + ($member->id * 13) % 28),
            'password_is_onetime' => false,
            ...$attributes,
        ]);
    }

    private function contacts(User $user): void
    {
        $phone = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => Czech::phone()]);
        $phone->countries()->attach(Country::query()->where('country_iso', 'CZE')->value('id'));

        $email = Contact::factory()->createOne([
            'type' => Contact::EMAIL,
            'value' => Czech::email((string) $user->name, (string) $user->surname),
        ]);

        $user->contacts()->attach($phone->id, [
            'mail_redirection' => false,
            'comment' => $user->id % 4 === 0 ? 'volat po 17. hodině' : null,
        ]);
        $user->contacts()->attach($email->id, ['mail_redirection' => true, 'comment' => null]);

        if ($user->id % 5 !== 0) {
            return;
        }

        $private = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => Czech::phone()]);
        PrivateUsersContact::factory()->createOne([
            'user_id' => $user->id,
            'contact_id' => $private->id,
            'description' => self::PRIVATE_CONTACTS[intdiv($user->id, 5) % count(self::PRIVATE_CONTACTS)],
        ]);
    }

    /**
     * Every member who is not an applicant pays a tariff from the day they entered.
     *
     * @param  list<Affiliation>  $affiliations
     */
    private function fees(array $affiliations): void
    {
        $regular = Fee::query()->where('name', 'Základní')->value('id');
        $half = Fee::query()->where('name', 'Poloviční')->value('id');

        foreach ($affiliations as $index => $affiliation) {
            if ($affiliation->isApplicant()) {
                continue;
            }

            MembersFee::factory()->createOne([
                'fee_id' => $index % 9 === 5 ? $half : $regular,
                'affiliation_id' => $affiliation->id,
                'activation_date' => $affiliation->entrance_date,
                'deactivation_date' => $affiliation->leaving_date ?? '2040-12-31',
                'comment' => $index % 9 === 5 ? 'Sleva pro důchodce' : '',
            ]);
        }
    }

    /**
     * What a member's detail can show beyond the basics: an interrupt that runs, one that ended, a whitelist, a transfer.
     *
     * @param  list<Affiliation>  $affiliations
     */
    private function states(array $affiliations): void
    {
        $interrupt = Fee::query()->where('special_type_id', CatalogueSeeder::INTERRUPT_FEE)->value('id');

        foreach ([
            [$affiliations[1], now()->subMonths(2), now()->addMonths(4), 'Pracovní pobyt v zahraničí', 0],
            [$affiliations[2], now()->subMonths(14), now()->subMonths(8), 'Rekonstrukce domu', 0],
            [$affiliations[9], now()->subMonth(), now()->addMonths(2), 'Stěhování, po přerušení členství končí', 1],
        ] as [$affiliation, $from, $to, $comment, $ends]) {
            $period = MembersFee::factory()->createOne([
                'fee_id' => $interrupt,
                'affiliation_id' => $affiliation->id,
                'activation_date' => $from->toDateString(),
                'deactivation_date' => $to->toDateString(),
                'priority' => 0,
                'comment' => '',
            ]);

            MembershipInterrupt::factory()->createOne([
                'affiliation_id' => $affiliation->id,
                'members_fee_id' => $period->id,
                'comment' => $comment,
                'end_after_interrupt_end' => $ends,
            ]);
        }

        MembersWhitelist::factory()->createOne([
            'member_id' => $affiliations[3]->member_id,
            'user_id' => User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->value('id'),
            'permanent' => true,
            'since' => now()->subYear(),
            'until' => now()->addYear(),
            'comment' => 'Správce uzlu, příspěvky řeší zápočtem',
        ]);

        MembershipTransfer::factory()->createOne([
            'from_affiliation_id' => $affiliations[count($affiliations) - 1]->id,
            'to_affiliation_id' => $affiliations[count($affiliations) - 2]->id,
        ]);
    }
}
