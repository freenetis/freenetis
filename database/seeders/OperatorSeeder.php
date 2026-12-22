<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Street;
use App\Models\Town;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Seeder;

/** The association everyone is a member of, with its chairman; before the fees and the sequences, which belong to it. */
class OperatorSeeder extends Seeder
{
    use ContinuesSequences;

    /** The id a legacy database gives its association (`Member_Model::ASSOCIATION`). */
    public const int ASSOCIATION = 1;

    public function run(): void
    {
        $member = Member::query()->find(self::ASSOCIATION) ?? $this->association();
        Operator::query()->firstOrCreate(['member_id' => $member->id], ['founded_on' => '2005-03-01']);
        $this->continueAfter('members');
    }

    private function association(): Member
    {
        $town = Town::query()->where('quarter', 'Slavičín')->firstOrFail();
        $association = Member::factory()->createOne([
            'id' => self::ASSOCIATION,
            'name' => 'Sdružení Vlára.net',
            'organization_identifier' => '26612345',
            'address_point_id' => AddressPoint::factory()->createOne([
                'country_id' => Country::query()->where('country_iso', 'CZE')->value('id'),
                'town_id' => $town->id,
                'street_id' => Street::query()->where('town_id', $town->id)->orderBy('id')->value('id'),
                'street_number' => '63',
            ])->id,
        ]);

        User::factory()->createOne([
            'member_id' => $association->id,
            'type' => UserKind::MainUser,
            'name' => 'Pavel',
            'surname' => 'Hlavica',
            'pre_title' => 'Ing.',
            'login' => Czech::login('Pavel', 'Hlavica'),
            'birthday' => '1959-06-14',
            'password_is_onetime' => false,
            'comment' => 'předseda sdružení',
        ]);

        return $association;
    }
}
