<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Members;

use App\Domain\Contacts\Actions\GiveContact;
use App\Domain\Contacts\Events\ContactGiven;
use App\Domain\Members\Actions\AddAffiliation;
use App\Domain\Members\Actions\ApproveApplicants;
use App\Domain\Members\Actions\EndMembership;
use App\Domain\Members\Actions\EndMemberships;
use App\Domain\Members\Actions\RefuseApplicant;
use App\Domain\Members\Actions\RestoreMember;
use App\Domain\Members\Actions\RestoreMembership;
use App\Domain\Members\Actions\UpdateMember;
use App\Domain\Members\Events\AffiliationOpened;
use App\Domain\Members\Events\ApplicantApproved;
use App\Domain\Members\Events\ApplicantRefused;
use App\Domain\Members\Events\MemberRestored;
use App\Domain\Members\Events\MembershipEndCalledOff;
use App\Domain\Members\Events\MembershipEnded;
use App\Domain\Members\Events\MembershipEndPlanned;
use App\Domain\Members\Events\MembershipRestored;
use App\Domain\Members\Events\MemberUpdated;
use App\Domain\Users\Actions\AddUser;
use App\Domain\Users\Actions\ArchiveUser;
use App\Domain\Users\Actions\RestoreUser;
use App\Domain\Users\Events\UserAdded;
use App\Domain\Users\Events\UserArchived;
use App\Domain\Users\Events\UserRestored;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Operator;
use App\Models\User;
use App\Support\Events\DomainEvent;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\Support\MakesDeductions;
use Tests\TestCase;

/** What the finished actions announce, heard as one shared listener will hear it. */
class MembershipEventsTest extends TestCase
{
    use MakesDeductions;
    use RefreshDatabase;

    private Operator $operator;

    private User $author;

    /** @var list<DomainEvent> */
    private array $heard = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-20 12:00:00');
        app(Settings::class)->set('finance_enabled', true);
        app(Settings::class)->set('deduct_day', 15);

        $this->operator = $this->newOperator('Sdružení');
        // Fees are deducted up to the day the operator deducted them from somebody last.
        $this->payingMember($this->operator);
        $this->author = User::factory()->createOne();
        $this->actingAs($this->author);

        Event::listen(DomainEvent::class, function (DomainEvent $event): void {
            $this->heard[] = $event;
        });
    }

    public function test_an_approval_is_announced_once_and_the_dry_run_of_several_is_not(): void
    {
        [$first, $second] = [$this->applicant(), $this->applicant()];

        app(ApproveApplicants::class)->handle(new Collection([$first, $second]), ['entrance_date' => '2026-06-20'], null, $this->author);

        $this->assertSame([ApplicantApproved::class, ApplicantApproved::class], $this->names());
        $this->assertEquals(new ApplicantApproved($first), $this->heard[0]);
        $this->assertSame(
            ['subjectType' => 'affiliations', 'subjectId' => $first->id, 'causerId' => $this->author->id, 'memberId' => $first->member_id, 'operatorId' => $this->operator->id],
            get_object_vars($this->heard[0]),
        );
    }

    public function test_a_refusal_says_whether_the_member_was_archived(): void
    {
        app(RefuseApplicant::class)->handle($gone = $this->applicant(), null, $this->author);

        $member = $this->member(['type' => Affiliation::REGULAR, 'entrance_date' => '2026-06-16'], $this->operator);
        $application = $this->affiliate($member, ['type' => Affiliation::APPLICANT], $this->newOperator('Firma'));
        app(RefuseApplicant::class)->handle($application, null, $this->author);

        $this->assertEquals([new ApplicantRefused($gone, true), new ApplicantRefused($application, false)], $this->heard);

        $back = app(RestoreMember::class)->handle(Member::onlyTrashed()->findOrFail($gone->member_id));
        $this->assertEquals(new MemberRestored($back), $this->heard[2]);
        $this->assertCount(3, $this->heard);
    }

    public function test_an_end_that_waits_for_the_agreement_to_the_money_is_not_announced(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));

        try {
            app(EndMembership::class)->handle($affiliation, CarbonImmutable::parse('2026-04-30'), null, $this->author->id);
            $this->fail('The money moves, so it has to be agreed to.');
        } catch (FeesWouldChange) {
            $this->assertSame([], $this->heard);
        }
    }

    public function test_a_planned_end_is_announced_and_the_night_announces_the_end_itself(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));

        app(EndMembership::class)->handle($affiliation, CarbonImmutable::parse('2026-06-20'), null, $this->author->id);
        app(EndMembership::class)->handle($affiliation, CarbonImmutable::parse('2026-06-20'), null, $this->author->id);
        $this->assertEquals([new MembershipEndPlanned($affiliation, '2026-06-20')], $this->heard, 'The same day again is no news.');

        auth()->guard()->forgetUser();
        app(EndMemberships::class)->handle(CarbonImmutable::parse('2026-06-21'));
        $this->assertSame([MembershipEndPlanned::class, MembershipEnded::class], $this->names());
        $this->assertNull($this->heard[1]->causerId);
    }

    public function test_calling_an_end_off_differs_from_coming_back(): void
    {
        $planned = $this->affiliationOf($this->member(['type' => Affiliation::REGULAR, 'entrance_date' => '2026-06-16', 'leaving_date' => '2026-07-31'], $this->operator));
        $over = $this->affiliationOf($this->member(['type' => Affiliation::FORMER, 'entrance_date' => '2026-06-16', 'leaving_date' => '2026-06-18'], $this->operator));

        app(RestoreMembership::class)->handle($planned, Affiliation::REGULAR, null, $this->author->id);
        app(RestoreMembership::class)->handle($over, Affiliation::REGULAR, null, $this->author->id);

        $this->assertEquals([new MembershipEndCalledOff($planned), new MembershipRestored($over)], $this->heard);
    }

    public function test_the_member_their_users_and_contacts_announce_themselves(): void
    {
        $member = $this->member(['type' => Affiliation::REGULAR, 'entrance_date' => '2026-06-16'], $this->operator);
        $firm = $this->newOperator('Firma');
        $this->heard = [];

        app(UpdateMember::class)->handle($member, ['name' => 'Jiný'], null, null);
        $user = app(AddUser::class)->handle($member, ['name' => 'Jan', 'surname' => 'Nový', 'login' => 'novy.jan'])->user;
        $contact = app(GiveContact::class)->handle($user, Contact::EMAIL, 'jan@example.com');
        app(GiveContact::class)->handle($user, Contact::EMAIL, 'jan@example.com');
        $opened = app(AddAffiliation::class)->handle($member, new Affiliation(['operator_id' => $firm->id]), ['type' => Affiliation::REGULAR, 'entrance_date' => '2026-06-20'], null, $this->author);

        $this->assertEquals([new MemberUpdated($member), new UserAdded($user), new ContactGiven($contact, $user), new AffiliationOpened($opened)], $this->heard);
    }

    public function test_a_user_archived_on_their_own_and_back(): void
    {
        $user = User::factory()->createOne(['type' => UserKind::Other]);

        app(ArchiveUser::class)->handle($user, $this->author, null);
        $back = app(RestoreUser::class)->handle($user);

        $this->assertEquals([new UserArchived($user), new UserRestored($back)], $this->heard);
    }

    public function test_what_is_rolled_back_was_never_heard(): void
    {
        $member = $this->member(['type' => Affiliation::REGULAR], $this->operator);

        try {
            DB::transaction(static function () use ($member): never {
                MemberUpdated::dispatch($member);

                throw new RuntimeException;
            });
        } catch (RuntimeException) {
            $this->assertSame([], $this->heard);
        }
    }

    /** @return list<class-string> */
    private function names(): array
    {
        return array_map(static fn (DomainEvent $event): string => $event::class, $this->heard);
    }

    private function applicant(): Affiliation
    {
        $member = $this->member(['type' => Affiliation::APPLICANT, 'entrance_date' => null, 'entrance_fee' => 0], $this->operator);
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        return $this->affiliationOf($member);
    }
}
