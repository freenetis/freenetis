<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Domain\Contacts\Events\ContactGiven;
use App\Domain\Members\Events\MemberCreated;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\SequenceKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Sequence;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesAddresses;
use Tests\Support\MakesDeductions;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Legacy `members/add`. */
class MemberCreateTest extends TestCase
{
    use MakesAddresses;
    use MakesDeductions;
    use RefreshDatabase;
    use UserWithPermissions;

    private const int REGULAR = 2;

    private Operator $operator;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        app(Settings::class)->set('finance_enabled', true);

        DB::statement("select setval('enum_type_names_id_seq', 1000), setval('enum_types_id_seq', 1000)");

        foreach ([EnumTypeName::MEMBER_TYPES => 'Member type', 21 => 'Contact type'] as $id => $name) {
            EnumTypeName::query()->find($id) ?? EnumTypeName::query()->forceCreate(['id' => $id, 'type_name' => $name]);
        }

        foreach ([[Affiliation::APPLICANT, 'Applicant', EnumTypeName::MEMBER_TYPES], [self::REGULAR, 'Regular member', EnumTypeName::MEMBER_TYPES], [3, 'Honorary member', EnumTypeName::MEMBER_TYPES], [Affiliation::FORMER, 'Former member', EnumTypeName::MEMBER_TYPES]] as [$id, $value, $type]) {
            EnumType::query()->find($id) ?? EnumType::query()->forceCreate(['id' => $id, 'type_id' => $type, 'value' => $value]);
        }

        AccountAttribute::query()->find(AccountAttribute::CREDIT) ?? AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        $this->country();
        $this->operator = $this->newOperator('Sdružení');
        $this->author = $this->userWith('members.new', 'members.view', 'members.organization_id.new', 'members.vat_organization_identifier.new', 'members.registration.edit');
    }

    public function test_the_form_says_what_a_new_member_needs(): void
    {
        $types = EnumTypeName::query()->firstOrCreate(['type_name' => EnumTypeName::FEE_TYPES]);
        $entrance = EnumType::query()->create(['type_id' => $types->id, 'value' => 'entrance fee']);
        Fee::factory()->createOne(['operator_id' => $this->operator->id, 'type_id' => $entrance->id, 'fee' => 1000, 'from' => '2000-01-01', 'to' => '2100-01-01']);

        $answer = $this->actingAs($this->author)->getJson('/app/v1/members/create')->assertOk();
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());

        $answer->assertJsonPath('meta.submit', ['method' => 'POST', 'uri' => 'members?operator='.$this->operator->id])
            ->assertJsonMissingPath('meta.choose_operator')
            ->assertJsonPath('data.type', self::REGULAR)
            ->assertJsonPath('data.entrance_fee', 1000)
            ->assertJsonPath('data.debt_payment_rate', 1000)
            ->assertJsonPath('data.entrance_date', now()->toDateString())
            ->assertJsonPath('data.password', null)
            ->assertJsonPath('data.country_id', null)
            ->assertJsonPath('data.phone_country_id', null);
        $this->assertSame(
            ['basic', 'login', 'address', 'domicile', 'contact', 'account', 'additional'],
            array_column((array) $answer->json('meta.groups'), 'name'),
        );
        $this->assertSame([self::REGULAR, 3], array_column((array) ($this->described($answer, 'type')['options'] ?? []), 'value'));
        $this->assertTrue($this->described($answer, 'password')['confirmed'] ?? false);
        $this->assertSame(
            ['value' => $this->country()->id, 'label' => 'Česko', 'country' => 'cz', 'phone' => ['code' => '420', 'trunk' => null, 'pattern' => '^(?:(?:[2-57-9]\d|60)\d{7})$']],
            array_find((array) ($this->described($answer, 'phone_country_id')['options'] ?? []), fn (mixed $option): bool => data_get($option, 'value') === $this->country()->id),
        );
        $this->assertSame('phone_country_id', $this->described($answer, 'phone')['dialled_by'] ?? null);
        $this->assertSame('ares-subjects', data_get($this->described($answer, 'organization_identifier'), 'fill_from.uri'));
    }

    public function test_a_member_is_added_with_all_that_belongs_to_them(): void
    {
        $role = Role::findOrCreate('Člen');
        app(Settings::class)->set('member_role_id', (int) $role->id);
        app(Settings::class)->set('allowed_subnets_default_count', 3);

        Event::fake([MemberCreated::class, ContactGiven::class]);

        $answer = $this->store()->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('meta.message', 'Člen byl úspěšně přidán.')
            ->assertJsonMissingPath('meta.one_time_password');
        ContractSchema::assertMatches('app/createdWithPassword', (string) $answer->getContent());

        $member = $this->added($answer->json('data.id'));
        Event::assertDispatchedOnce(MemberCreated::class);
        Event::assertDispatched(static fn (MemberCreated $event): bool => $event->subjectId === $member->id);
        Event::assertDispatched(ContactGiven::class);
        $this->assertSame(['Jan Nový', $this->author->id, null], [$member->name, $member->user_id, $member->domicile]);
        $this->assertSame(3, $member->allowedSubnetsCount?->count);

        $affiliation = $this->affiliationOf($member);
        $this->assertSame(
            [$this->operator->id, AffiliationKind::Member, self::REGULAR, '2026-01-20', '500.00', '100.00', true],
            [$affiliation->operator_id, $affiliation->kind, $affiliation->type, $affiliation->entrance_date?->toDateString(), $affiliation->entrance_fee, $affiliation->debt_payment_rate, $affiliation->registration],
        );

        $account = Account::query()->where('affiliation_id', $affiliation->id)->sole();
        $this->assertSame(['Nový Jan', AccountAttribute::CREDIT, '0.00', '4567'], [$account->name, $account->account_attribute_id, $account->balance, $account->variableSymbols()->sole()->variable_symbol]);

        $user = User::query()->where('member_id', $member->id)->sole();
        $this->assertSame(['jannovy', UserKind::MainUser, false, '1980-05-01'], [$user->login, $user->type, $user->password_is_onetime, $user->birthday?->toDateString()]);
        $this->assertTrue(Hash::check('tajne-heslo', (string) $user->password));
        $this->assertSame(10, strlen((string) $user->application_password));
        $this->assertTrue($user->hasRole($role));
        $this->assertEqualsCanonicalizing(['777123456', 'jan@example.com'], $user->contacts()->pluck('value')->all());
        $this->assertSame([$this->country()->id], $user->contacts()->where('type', Contact::PHONE)->sole()->countries()->pluck('countries.id')->all());
    }

    public function test_the_member_is_named_after_the_organization(): void
    {
        $id = $this->store(['organization_name' => 'Obec Lhota', 'organization_identifier' => '00 006 947'])->assertCreated()->json('data.id');
        $member = $this->added($id);

        $this->assertSame(['Obec Lhota', '00006947', 'Obec Lhota'], [$member->name, $member->organization_identifier, Account::query()->where('member_id', $member->id)->sole()->name]);
    }

    public function test_a_generated_password_is_told_once_and_logged_nowhere(): void
    {
        $answer = $this->store(['generate_password' => true, 'password' => null, 'password_confirmation' => null])->assertCreated();
        $password = $answer->json('meta.one_time_password');

        $this->assertIsString($password);
        $this->assertSame(10, strlen($password));
        $user = User::query()->where('member_id', $answer->json('data.id'))->sole();
        $this->assertTrue($user->password_is_onetime);
        $this->assertTrue(Hash::check($password, (string) $user->password));
        $this->assertTrue(Activity::query()->where('subject_type', 'users')->where('subject_id', $user->id)->exists());
        $this->assertStringNotContainsString($password, Activity::query()->get()->toJson());
        $this->assertStringNotContainsString((string) $user->application_password, Activity::query()->get()->toJson());
    }

    public function test_the_domicile_is_kept_where_it_differs(): void
    {
        $town = $this->town('Slavičín', '76321');
        $address = ['domicile_town_id' => $town->id, 'domicile_street_id' => $this->street($town, 'Horní náměstí')->id, 'domicile_country_id' => $this->country()->id];

        $same = $this->store(['domicile_use' => true, ...$address, 'domicile_street_number' => '367/5'])->assertCreated();
        $this->assertNull($this->added($same->json('data.id'))->domicile);

        $other = $this->store([...$this->another(), 'domicile_use' => true, ...$address, 'domicile_street_number' => '12'])->assertCreated();
        $this->assertSame('12', $this->added($other->json('data.id'))->domicile?->street_number);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    #[DataProvider('refused')]
    public function test_a_wrong_value_is_refused(array $values, string $field, ?string $message = null): void
    {
        $answer = $this->store($values)->assertUnprocessable()->assertJsonValidationErrors($field);

        if ($message !== null) {
            $answer->assertJsonPath("errors.{$field}.0", $message);
        }
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: string, 2?: string}> */
    public static function refused(): iterable
    {
        yield 'no name' => [['name' => ''], 'name'];
        yield 'a former member' => [['type' => Affiliation::FORMER], 'type'];
        yield 'an applicant' => [['type' => Affiliation::APPLICANT], 'type'];
        yield 'a short login' => [['login' => 'jan'], 'login'];
        yield 'a login with an accent' => [['login' => 'jánnový'], 'login', 'Přihlašovací jméno smí mít jen malá písmena bez diakritiky a číslice a začíná písmenem.'];
        yield 'a short password' => [['password' => 'kratke', 'password_confirmation' => 'kratke'], 'password'];
        yield 'a weak password' => [['password' => 'tajneheslo', 'password_confirmation' => 'tajneheslo'], 'password', 'Heslo je příliš slabé. Přidejte číslice, velká písmena nebo jiné znaky.'];
        yield 'passwords that differ' => [['password_confirmation' => 'jine-heslo'], 'password', 'Hesla se neshodují.'];
        yield 'a number of no Czech network' => [['phone' => '177123456'], 'phone', 'Číslo neodpovídá předvolbě +420 (Česko).'];
        yield 'a short number' => [['phone' => '77712345'], 'phone'];
        yield 'no phone' => [['phone' => ''], 'phone'];
        yield 'no e-mail' => [['email' => 'jan'], 'email'];
        yield 'an e-mail without a domain' => [['email' => 'jan@seznam'], 'email'];
        yield 'no symbol' => [['variable_symbol' => ''], 'variable_symbol'];
        yield 'a long symbol' => [['variable_symbol' => '12345678901'], 'variable_symbol', 'Variabilní symbol je nejvýš 10 číslic.'];
        yield 'a negative fee' => [['entrance_fee' => -1], 'entrance_fee'];
        yield 'entering tomorrow' => [['entrance_date' => '2126-01-01'], 'entrance_date', 'Datum vstupu nemůže být v budoucnosti.'];
        yield 'entering before the foundation' => [['entrance_date' => '1990-01-01'], 'entrance_date'];
        yield 'no birthday' => [['birthday' => null], 'birthday'];
        yield 'no number of the house' => [['street_number' => ''], 'street_number'];
    }

    public function test_what_somebody_else_has_is_refused(): void
    {
        $this->operator->update(['founded_on' => '2001-01-01']);
        $this->store()->assertCreated();

        $this->store()->assertUnprocessable()->assertJsonValidationErrors(['login', 'phone', 'email', 'variable_symbol']);

        app(Settings::class)->set('user_phone_duplicities_enabled', true);
        app(Settings::class)->set('user_email_duplicities_enabled', true);
        $this->store(['login' => 'jannovy2', 'variable_symbol' => '4568'])->assertCreated();
        $this->assertSame([1, 1], [Contact::query()->where('value', '777123456')->count(), Contact::query()->where('value', 'jan@example.com')->count()]);
    }

    public function test_the_same_number_after_another_prefix_is_another_number(): void
    {
        $slovakia = Country::factory()->createOne(['country_name' => 'Slovakia', 'country_iso' => 'SVK', 'country_code' => '421', 'enabled' => true]);

        $this->store(['phone' => '222345678'])->assertCreated();
        $this->store([...$this->another(), 'phone' => '222345678'])->assertJsonValidationErrors('phone');
        $this->store([...$this->another(), 'phone_country_id' => $slovakia->id, 'phone' => '222345678'])->assertCreated();
        $this->assertSame(2, Contact::query()->where('value', '222345678')->count());
    }

    public function test_the_country_of_the_installation_is_the_prefix_offered_first(): void
    {
        app(Settings::class)->set('default_country', (string) $this->country()->id);

        $this->actingAs($this->author)->getJson('/app/v1/members/create')->assertJsonPath('data.phone_country_id', $this->country()->id);
    }

    public function test_a_main_user_without_a_role_is_said(): void
    {
        app(Settings::class)->set('member_role_id', 0);

        $this->store()->assertCreated()->assertJsonCount(1, 'meta.warnings');
    }

    #[DataProvider('writtenPhones')]
    public function test_a_phone_is_kept_as_its_digits(string $written): void
    {
        $id = $this->store(['phone' => $written])->assertCreated()->json('data.id');

        $this->assertTrue(User::query()->where('member_id', $id)->sole()->contacts()->where('value', '777123456')->exists());
    }

    /** @return iterable<string, array{string}> */
    public static function writtenPhones(): iterable
    {
        yield 'in groups' => ['777 123 456'];
        yield 'with dashes' => ['777-123-456'];
        yield 'with its prefix' => ['+420 777 123 456'];
        yield 'with its prefix by zeros' => ['00420777123456'];
    }

    public function test_a_slovak_number_loses_the_zero_it_is_dialled_with_at_home(): void
    {
        $slovakia = Country::factory()->createOne(['country_name' => 'Slovakia', 'country_iso' => 'SVK', 'country_code' => '421', 'enabled' => true]);

        $this->store(['phone_country_id' => $slovakia->id, 'phone' => '0905 123 456'])->assertCreated();
        $this->assertTrue(Contact::query()->where('value', '905123456')->exists());
        $this->store([...$this->another(), 'phone_country_id' => $slovakia->id, 'phone' => '105123456'])->assertJsonValidationErrors('phone');
    }

    public function test_a_symbol_is_made_by_the_generator(): void
    {
        app(Settings::class)->set('variable_key_generator_id', 'pvfree');

        $this->actingAs($this->author)->getJson('/app/v1/members/create')->assertJsonPath('data.generate_variable_symbol', true);
        $id = $this->store(['generate_variable_symbol' => true, 'variable_symbol' => null])->assertCreated()->json('data.id');
        $this->assertIsInt($id);
        $this->assertStringStartsWith((string) $id, VariableSymbol::query()->sole()->variable_symbol);

        $this->store([...$this->another(), 'generate_variable_symbol' => false, 'variable_symbol' => '99'])->assertCreated();
        $this->assertTrue(VariableSymbol::query()->where('variable_symbol', '99')->exists());
    }

    public function test_a_symbol_somebody_has_saves_nothing(): void
    {
        app(Settings::class)->set('variable_key_generator_id', 'member_id');
        $next = DB::scalar("select nextval('members_id_seq')");
        $this->assertIsInt($next);
        VariableSymbol::factory()->createOne(['account_id' => $this->creditAccountOf($this->member([], $this->operator))->id, 'variable_symbol' => (string) ($next + 2)]);
        $before = Member::query()->count();

        $this->store(['generate_variable_symbol' => true])->assertConflict();
        $this->assertSame($before, Member::query()->count());
    }

    public function test_a_number_of_the_sequence_is_offered_and_kept(): void
    {
        app(Settings::class)->set('member_sequence_numbers_enabled', true);
        $sequence = Sequence::factory()->createOne(['operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'active' => true, 'prefix' => 'A', 'num_length' => 3, 'starting_value' => 1]);

        $this->actingAs($this->author)->getJson("/app/v1/operators/{$this->operator->id}/sequence-number?sequence={$sequence->id}")
            ->assertOk()->assertExactJson(['value' => 'A001', 'notice' => null]);
        $this->store(['sequence_id' => $sequence->id])->assertJsonValidationErrors('sequence_number');
        $id = $this->store(['sequence_id' => $sequence->id, 'sequence_number' => 'A001'])->assertCreated()->json('data.id');
        $this->assertSame('A001', $this->affiliationOf($this->added($id))->sequence_number);
        $this->store([...$this->another(), 'sequence_id' => $sequence->id, 'sequence_number' => 'A001'])->assertJsonValidationErrors('sequence_number');
    }

    public function test_among_several_operators_one_is_chosen_first(): void
    {
        $firm = $this->newOperator('Firma');
        $this->affiliate($this->member([], $this->operator), ['kind' => AffiliationKind::Customer], $firm);

        $answer = $this->actingAs($this->author)->getJson('/app/v1/members/create')->assertOk();
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());
        $answer->assertJsonPath('meta.choose_operator', [['id' => $this->operator->id, 'name' => 'Sdružení'], ['id' => $firm->id, 'name' => 'Firma']]);

        $this->actingAs($this->author)->getJson("/app/v1/members/create?operator={$firm->id}")->assertOk()
            ->assertJsonMissingPath('meta.choose_operator')
            ->assertJsonPath('data.kind', 'customer')
            ->assertJsonPath('meta.submit.uri', "members?operator={$firm->id}");

        $this->actingAs($this->author)->postJson('/app/v1/members', $this->values())->assertConflict()->assertJsonPath('message', 'Nejdřív vyberte, ke komu nový člen patří.');
        $id = $this->store(['kind' => 'customer'], $firm)->assertCreated()->json('data.id');
        $this->assertSame([$firm->id, AffiliationKind::Customer], [$this->affiliationOf($this->added($id))->operator_id, $this->affiliationOf($this->added($id))->kind]);
    }

    public function test_an_operator_of_another_tenant_is_not_taken(): void
    {
        $this->newOperator('Firma');
        $foreign = app(Tenancy::class)->within(Tenant::factory()->createOne(), fn (): Operator => $this->newOperator('Cizí'));

        $this->actingAs($this->author)->postJson("/app/v1/members?operator={$foreign->id}", $this->values())->assertConflict();
    }

    public function test_a_tenant_without_an_operator_keeps_no_membership(): void
    {
        $inner = Tenant::factory()->createOne();
        $author = app(Tenancy::class)->within($inner, function (): User {
            app(Settings::class)->set('finance_enabled', true);

            return $this->userWith('members.new');
        });

        $form = $this->actingAs($author)->getJson("/app/v1/t/{$inner->slug}/members/create")->assertOk()->assertJsonPath('meta.submit.uri', 'members');
        $this->assertSame([], array_intersect(['type', 'entrance_fee', 'entrance_date', 'variable_symbol', 'kind', 'registration'], array_keys((array) $form->json('data'))));

        $id = $this->actingAs($author)->postJson("/app/v1/t/{$inner->slug}/members", $this->values())->assertCreated()->json('data.id');
        app(Tenancy::class)->within($inner, function () use ($id): void {
            $member = $this->added($id);
            $this->assertCount(0, $member->affiliations);
            $this->assertSame(0, Account::query()->where('member_id', $member->id)->count());
        });
    }

    public function test_without_the_right_nothing_is_added(): void
    {
        $reader = $this->userWith('members.view');

        $this->actingAs($reader)->getJson('/app/v1/members/create')->assertForbidden();
        $this->actingAs($reader)->postJson('/app/v1/members', $this->values())->assertForbidden();
        $this->assertNotContains('create', array_column((array) $this->actingAs($reader)->getJson('/app/v1/members')->json('meta.actions'), 'name'));
        $this->assertContains('create', array_column((array) $this->actingAs($this->author)->getJson('/app/v1/members')->json('meta.actions'), 'name'));
    }

    public function test_the_identifiers_and_the_registration_have_rights_of_their_own(): void
    {
        $author = $this->userWith('members.new');
        $data = (array) $this->actingAs($author)->getJson('/app/v1/members/create')->json('data');

        $this->assertSame([], array_intersect(['organization_identifier', 'vat_organization_identifier', 'registration'], array_keys($data)));
        $id = $this->actingAs($author)->postJson('/app/v1/members', [...$this->values(), 'organization_identifier' => '12345678'])->assertCreated()->json('data.id');
        $this->assertNull($this->added($id)->organization_identifier);
        $this->assertFalse($this->affiliationOf($this->added($id))->registration);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return TestResponse<Response>
     */
    private function store(array $values = [], ?Operator $of = null): TestResponse
    {
        return $this->actingAs($this->author)->postJson('/app/v1/members?operator='.($of ?? $this->operator)->id, [...$this->values(), ...$values]);
    }

    private function added(mixed $id): Member
    {
        return Member::query()->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> what tells a second member from the first */
    private function another(): array
    {
        return ['login' => 'petrdalsi', 'phone' => '777999888', 'email' => null, 'variable_symbol' => '4568'];
    }

    /** @return array<string, mixed> */
    private function values(): array
    {
        $town = $this->town('Slavičín', '76321');

        return [
            'name' => 'Jan',
            'surname' => 'Nový',
            'type' => self::REGULAR,
            'login' => 'jannovy',
            'password' => 'tajne-heslo',
            'password_confirmation' => 'tajne-heslo',
            'town_id' => $town->id,
            'street_id' => $this->street($town, 'Horní náměstí')->id,
            'street_number' => '367/5',
            'country_id' => $this->country()->id,
            'phone_country_id' => $this->country()->id,
            'phone' => '777123456',
            'email' => 'jan@example.com',
            'variable_symbol' => '4567',
            'entrance_fee' => 500,
            'debt_payment_rate' => 100,
            'birthday' => '1980-05-01',
            'entrance_date' => '2026-01-20',
            'registration' => true,
        ];
    }

    /**
     * @param  TestResponse<Response>  $answer
     * @return array<string, mixed>
     */
    private function described(TestResponse $answer, string $name): array
    {
        /** @var list<array{fields: list<array<string, mixed>>}> $groups */
        $groups = $answer->json('meta.groups');

        foreach (array_merge(...array_column($groups, 'fields')) as $field) {
            if ($field['name'] === $name) {
                return $field;
            }
        }

        $this->fail("The form has no {$name}.");
    }
}
