<?php

declare(strict_types=1);

namespace Tests\Feature\Domain;

use App\Domain\Auth\Actions\AttemptLogin;
use App\Domain\Auth\Actions\ChangeOneTimePassword;
use App\Domain\Auth\LoginOutcome;
use App\Domain\Auth\Queries\FirstMemberAccount;
use App\Domain\Auth\Queries\LandingPage;
use App\Models\Account;
use App\Models\LoginLog;
use App\Models\Member;
use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login domain actions without HTTP.
 *
 * The endpoint tests measure what the frontend sees; these measure the
 * order of decisions and the boundaries where they change. They need the
 * database (Eloquent actions), not the HTTP application.
 */
class AuthActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_login_that_fits_is_recorded_with_the_address_it_came_from(): void
    {
        $user = $this->user();

        $attempt = app(AttemptLogin::class)->handle('jan.novak', 'tajne-heslo', '10.1.2.3');

        $this->assertSame(LoginOutcome::Ok, $attempt->outcome);
        $this->assertSame($user->id, $attempt->user?->id);
        $this->assertSame('10.1.2.3', LoginLog::query()->where('user_id', $user->id)->sole()->IP_address);
    }

    public function test_a_wrong_password_records_nothing(): void
    {
        $user = $this->user();

        $attempt = app(AttemptLogin::class)->handle('jan.novak', 'jine-heslo', '10.1.2.3');

        $this->assertSame(LoginOutcome::InvalidCredentials, $attempt->outcome);
        $this->assertNull($attempt->user);
        $this->assertSame(0, LoginLog::query()->where('user_id', $user->id)->count());
    }

    /**
     * The member's lock is judged before the one-time password, as in the
     * legacy app: otherwise a locked member would be told to change the
     * password and learn that it was right.
     */
    public function test_a_locked_member_is_refused_before_the_one_time_password_is_noticed(): void
    {
        $member = Member::factory()->createOne(['locked' => true]);
        $this->user(memberId: $member->id, oneTime: true);

        $attempt = app(AttemptLogin::class)->handle('jan.novak', 'tajne-heslo', null);

        $this->assertSame(LoginOutcome::MemberLocked, $attempt->outcome);
    }

    public function test_a_one_time_password_permits_a_change_and_is_not_a_login(): void
    {
        $user = $this->user(oneTime: true);

        $attempt = app(AttemptLogin::class)->handle('jan.novak', 'tajne-heslo', '10.1.2.3');

        $this->assertSame(LoginOutcome::PasswordChangeRequired, $attempt->outcome);
        $this->assertSame($user->id, $attempt->user?->id);
        $this->assertSame(0, LoginLog::query()->count());
    }

    public function test_a_password_the_old_version_hashed_is_rewritten_on_the_way_through(): void
    {
        $user = User::factory()->createOne([
            'login' => 'jan.novak',
            'password' => sha1('tajne-heslo'),
            'password_is_onetime' => false,
            'member_id' => Member::factory(),
        ]);

        app(AttemptLogin::class)->handle('jan.novak', 'tajne-heslo', '10.1.2.3');

        $stored = (string) $user->fresh()?->password;

        $this->assertSame('bcrypt', password_get_info($stored)['algoName']);
        $this->assertTrue(Hash::check('tajne-heslo', $stored));
    }

    /**
     * A login without an address is recorded with NULL: an unknown address
     * must not mean the login did not happen. The column allows NULL for the
     * conversion too, where the legacy `varchar(15)` cut 1587 addresses.
     */
    public function test_a_login_without_an_address_is_recorded_without_one(): void
    {
        $user = $this->user();

        $attempt = app(AttemptLogin::class)->handle('jan.novak', 'tajne-heslo', null);

        $this->assertSame(LoginOutcome::Ok, $attempt->outcome);
        $this->assertSame(1, LoginLog::query()->where('user_id', $user->id)->count());
        $this->assertNull(LoginLog::query()->where('user_id', $user->id)->value('IP_address'));
    }

    public function test_a_permission_to_change_a_one_time_password_lasts_an_hour(): void
    {
        $user = $this->user(oneTime: true);
        $granted = now()->getTimestamp();
        $change = app(ChangeOneTimePassword::class);

        $this->travel(ChangeOneTimePassword::GRANT_SECONDS)->seconds();
        $this->assertTrue($change->handle($user->id, $granted, 'nove-heslo'));

        $user = $this->user(login: 'eva.svobodova', oneTime: true);
        $granted = now()->getTimestamp();

        $this->travel(ChangeOneTimePassword::GRANT_SECONDS + 1)->seconds();
        $this->assertFalse($change->handle($user->id, $granted, 'nove-heslo'));
    }

    public function test_a_password_that_is_not_one_time_is_not_changed_this_way(): void
    {
        $user = $this->user();

        $this->assertFalse(app(ChangeOneTimePassword::class)->handle($user->id, now()->getTimestamp(), 'nove-heslo'));
        $this->assertTrue(Hash::check('tajne-heslo', (string) $user->fresh()?->password));
    }

    public function test_a_permission_that_names_nobody_changes_nothing(): void
    {
        $change = app(ChangeOneTimePassword::class);

        $this->assertFalse($change->handle(null, now()->getTimestamp(), 'nove-heslo'));
        $this->assertFalse($change->handle(999_999, now()->getTimestamp(), 'nove-heslo'));
    }

    public function test_the_landing_page_follows_the_order_of_the_old_version(): void
    {
        $user = $this->user();
        $landing = app(LandingPage::class);

        $this->assertSame('members/show/'.$user->member_id, $landing->for($user));

        $user->update(['type' => 2]);
        $this->assertSame('users/show/'.$user->id, $landing->for($user->fresh() ?? $user));

        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'page' => 'vlans/show_all', 'default_page' => true]);
        $this->assertSame('vlans/show_all', $landing->for($user->fresh() ?? $user));
    }

    public function test_the_account_in_the_menu_is_the_first_of_the_member(): void
    {
        $member = Member::factory()->createOne();
        $second = Account::factory()->createOne(['member_id' => $member->id]);
        $first = Account::factory()->createOne(['member_id' => $member->id]);
        $account = app(FirstMemberAccount::class);

        $this->assertSame(min($first->id, $second->id), $account->of($member->id));
        $this->assertNull($account->of(null));
        $this->assertNull($account->of(Member::factory()->createOne()->id));
    }

    private function user(string $login = 'jan.novak', ?int $memberId = null, bool $oneTime = false): User
    {
        return User::factory()->createOne([
            'login' => $login,
            'password' => Hash::make('tajne-heslo'),
            'password_is_onetime' => $oneTime,
            'member_id' => $memberId ?? Member::factory(),
        ]);
    }
}
