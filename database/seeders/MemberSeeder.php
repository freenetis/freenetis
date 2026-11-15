<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Models\MembersWhitelist;
use App\Models\PrivateUsersContact;
use App\Models\Sequence as NumberSequence;
use App\Models\Street;
use App\Models\Town;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Členové a lidé kolem nich.
 *
 * Každý člen dostane přípojné místo, hlavního uživatele a jeho kontakty —
 * to je graf, který drží detail člena, takže co se tu nevyrobí, je na něm
 * prázdné místo. Pár členů je navíc jiných než ostatní: žadatel, bývalý
 * člen, člen s přerušeným členstvím a člen bez uživatele.
 */
class MemberSeeder extends Seeder
{
    use ContinuesSequences;

    private const int MEMBERS = 24;

    public function run(): void
    {
        $association = $this->association();

        $members = Member::factory()
            ->count(self::MEMBERS)
            ->sequence(fn (Sequence $sequence): array => [
                'type' => match ($sequence->index % 8) {
                    0 => Member::APPLICANT,
                    7 => Member::FORMER,
                    default => 2,
                },
                'address_point_id' => $this->place()->id,
            ])
            ->create([
                'entrance_date' => now()->subYears(3)->toDateString(),
                'entrance_fee' => '1000.00',
            ]);

        foreach ($members as $index => $member) {
            $this->domicile($member);

            // Poslední člen zůstane bez uživatele: detail takového člena
            // se otevírá a výpis jeho uživatelů je prázdný, což je stav,
            // na který stránka musí umět odpovědět.
            if ($index < self::MEMBERS - 1) {
                $this->people($member, $index);
            }
        }

        $this->states(array_values($members->all()), $association);
    }

    /**
     * Spolek sám (`Member_Model::ASSOCIATION`) — člen, který není
     * domácnost, nepočítá se mu zůstatek a převod členství se mu nenabízí.
     *
     * Zakládá se s jedničkou, protože tou jedničkou podle kódu je — a za
     * ní se posune sekvence, aby na ni další člen nesáhl.
     */
    private function association(): Member
    {
        $association = Member::query()->find(Member::ASSOCIATION) ?? Member::factory()->createOne([
            'id' => Member::ASSOCIATION,
            'name' => 'Sdružení',
            'type' => 2,
            'address_point_id' => $this->place()->id,
        ]);

        $this->continueAfter('members');

        return $association;
    }

    /** Přípojné místo na některé z ulic, které zavedl číselník. */
    private function place(): AddressPoint
    {
        $street = Street::query()->inRandomOrder()->first();

        return AddressPoint::factory()->createOne([
            'country_id' => Country::query()->value('id'),
            'town_id' => $street instanceof Street ? $street->town_id : Town::query()->value('id'),
            'street_id' => $street instanceof Street ? $street->id : null,
            'street_number' => (string) fake()->numberBetween(1, 200),
        ]);
    }

    /**
     * Adresu bydliště má jen část členů — stejně jako v produkci, kde ji
     * eviduje necelá pětina.
     */
    private function domicile(Member $member): void
    {
        if ($member->id % 5 !== 0) {
            return;
        }

        MembersDomicile::factory()->createOne([
            'member_id' => $member->id,
            'address_point_id' => $this->place()->id,
        ]);
    }

    private function people(Member $member, int $index): void
    {
        $main = User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'login' => 'clen'.$member->id,
            'password' => Hash::make('heslo-'.$member->id),
            'password_is_onetime' => false,
        ]);

        // Někteří členové mají víc uživatelů; výpis uživatelů člena pak
        // ukazuje víc než jeden řádek.
        if ($index % 4 === 0) {
            User::factory()->count(2)->create([
                'member_id' => $member->id,
                'type' => UserKind::Other,
            ]);
        }

        $this->contacts($main);
    }

    private function contacts(User $user): void
    {
        $phone = Contact::factory()->createOne([
            'type' => Contact::PHONE,
            'value' => (string) fake()->numberBetween(600000000, 799999999),
        ]);
        $phone->countries()->attach(Country::query()->value('id'));

        $email = Contact::factory()->createOne([
            'type' => Contact::EMAIL,
            'value' => fake()->unique()->safeEmail(),
        ]);

        $user->contacts()->attach($phone->id, ['mail_redirection' => false, 'comment' => 'volat večer']);
        $user->contacts()->attach($email->id, ['mail_redirection' => true, 'comment' => null]);

        PrivateUsersContact::factory()->createOne([
            'user_id' => $user->id,
            'contact_id' => $email->id,
        ]);
    }

    /**
     * Stavy, které detail člena umí ukázat: přerušené členství, převod
     * členství na jiného člena a bílá listina.
     *
     * @param  list<Member>  $members
     */
    private function states(array $members, Member $association): void
    {
        $sequence = NumberSequence::query()->first();

        foreach (array_slice($members, 0, 6) as $index => $member) {
            $member->update(['sequence_id' => $sequence?->id, 'sequence_number' => (string) (100 + $index)]);

            $fee = MembersFee::factory()->createOne([
                'member_id' => $member->id,
                'activation_date' => now()->subMonths(6)->toDateString(),
                'deactivation_date' => now()->addMonths(6)->toDateString(),
            ]);

            if ($index < 2) {
                MembershipInterrupt::factory()->createOne([
                    'member_id' => $member->id,
                    'members_fee_id' => $fee->id,
                    'end_after_interrupt_end' => $index === 1,
                ]);
            }
        }

        MembersWhitelist::factory()->createOne([
            'member_id' => $members[0]->id,
            'user_id' => User::query()->value('id'),
            'permanent' => true,
            'since' => now()->subYear(),
            'until' => now()->addYear(),
        ]);

        MembershipTransfer::factory()->createOne([
            'from_member_id' => $members[count($members) - 1]->id,
            'to_member_id' => $association->id,
        ]);
    }
}
