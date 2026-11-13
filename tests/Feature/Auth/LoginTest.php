<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\LoginLog;
use App\Models\Member;
use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * Přihlášení drží pořadí staré verze (`controllers/login.php:52`): jméno
 * a heslo, pak zámek člena, pak jednorázové heslo. Každý z těch kroků mění,
 * co uživatel uvidí.
 *
 * Třída, ne `it()`: uvnitř uzávěrky Pestu neumí statická analýza otypovat
 * `$this`, takže testy, které posílají požadavky, se píšou takhle — stejně
 * jako `SmokeTest`.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_in_with_a_password_hashed_by_the_old_version(): void
    {
        $user = $this->userWithPassword('tajne-heslo', legacy: true);

        $this->login()->assertOk();

        $this->assertSame($user->id, auth()->id());
    }

    public function test_it_rewrites_the_old_hash_to_bcrypt_on_the_first_login(): void
    {
        $user = $this->userWithPassword('tajne-heslo', legacy: true);

        $this->login()->assertOk();

        $stored = (string) $user->fresh()?->password;

        $this->assertNotSame(sha1('tajne-heslo'), $stored);
        $this->assertSame('bcrypt', password_get_info($stored)['algoName']);
        $this->assertTrue(Hash::check('tajne-heslo', $stored));
    }

    public function test_it_logs_in_with_a_bcrypt_password(): void
    {
        $this->userWithPassword('tajne-heslo');

        $this->login()->assertOk();

        $this->assertTrue(auth()->check());
    }

    public function test_it_ignores_the_case_of_the_login_as_utf8_czech_ci_did(): void
    {
        $this->userWithPassword('tajne-heslo');

        $this->login(username: 'Jan.Novak')->assertOk();
    }

    public function test_it_refuses_a_wrong_password(): void
    {
        $this->userWithPassword('tajne-heslo');

        $this->login('jine-heslo')->assertStatus(422);

        $this->assertFalse(auth()->check());
    }

    /**
     * Doba odpovědi nesmí prozradit, která jména existují.
     *
     * Bez uživatele by se bcrypt nepočítal vůbec a odpověď by přišla
     * řádově dřív než u existujícího jména se špatným heslem.
     */
    public function test_it_verifies_a_password_even_when_the_login_does_not_exist(): void
    {
        $this->userWithPassword('tajne-heslo');

        $hasher = Hash::spy();

        $this->login(username: 'nikdo.takovy')->assertStatus(422);

        $hasher->shouldHaveReceived('check')->once();
    }

    public function test_it_no_longer_accepts_a_password_hashed_with_md5(): void
    {
        User::factory()->createOne([
            'login' => 'jan.novak',
            'password' => md5('tajne-heslo'),
            'password_is_onetime' => false,
        ]);

        $this->login()->assertStatus(422);
    }

    /**
     * Odmítnuté přihlášení je odmítnutí jako každé jiné — `statesbox` se
     * zprávou v obálce. Frontend čte odmítnutí jen takhle: kdyby si tenhle
     * endpoint psal větu po svém, zůstala by v prohlížeči nepřečtená.
     */
    public function test_a_refused_login_is_a_refusal_like_any_other(): void
    {
        $this->userWithPassword('tajne-heslo');

        $response = $this->login('spatne-heslo');

        $response->assertStatus(422);
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', __('auth.failed'));
        ContractSchema::assertMatches('envelope', $response->getContent());
    }

    public function test_it_refuses_a_user_whose_member_is_locked(): void
    {
        $member = Member::factory()->createOne(['locked' => true]);
        $this->userWithPassword('tajne-heslo', memberId: $member->id);

        $this->login()
            ->assertStatus(422)
            ->assertJsonPath('_view.name', 'statesbox')
            ->assertJsonPath('data.message', __('auth.locked'));

        $this->assertFalse(auth()->check());
    }

    public function test_it_records_the_login_with_the_address_it_came_from(): void
    {
        $user = $this->userWithPassword('tajne-heslo');

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3']);
        $this->login()->assertOk();

        $log = LoginLog::query()->where('user_id', $user->id)->sole();

        $this->assertSame('10.1.2.3', $log->IP_address);
        $this->assertNotNull($log->time);
    }

    public function test_after_login_it_sends_the_reader_where_the_old_version_did(): void
    {
        $user = $this->userWithPassword('tajne-heslo');

        $this->login()->assertJsonPath('redirect', 'members/show/'.$user->member_id);
    }

    public function test_a_default_favourite_page_wins_over_the_member_detail(): void
    {
        $user = $this->userWithPassword('tajne-heslo');
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'page' => 'vlans/show_all', 'default_page' => true]);

        $this->login()->assertJsonPath('redirect', 'vlans/show_all');
    }

    public function test_an_ordinary_user_lands_on_their_own_detail(): void
    {
        $user = $this->userWithPassword('tajne-heslo');
        $user->update(['type' => 2]);

        $this->login()->assertJsonPath('redirect', 'users/show/'.$user->id);
    }

    public function test_the_session_and_csrf_cookies_keep_their_value_between_answers(): void
    {
        $name = Config::string('session.cookie');
        $first = $this->get('/app/v1/csrf');
        $session = (string) $first->getCookie($name, decrypt: false)?->getValue();
        $token = $first->getCookie('XSRF-TOKEN', decrypt: false)?->getValue();

        $second = $this->withUnencryptedCookie($name, $session)->get('/app/v1/csrf');

        $this->assertSame($session, $second->getCookie($name, decrypt: false)?->getValue());
        $this->assertSame($token, $second->getCookie('XSRF-TOKEN', decrypt: false)?->getValue());
    }

    public function test_it_logs_out(): void
    {
        $this->userWithPassword('tajne-heslo');
        $this->login();

        $this->postJson('/app/v1/logout')->assertOk();

        $this->assertFalse(auth()->check());
    }

    private function userWithPassword(
        string $password,
        bool $legacy = false,
        bool $onetime = false,
        ?int $memberId = null,
    ): User {
        return User::factory()->createOne([
            'login' => 'jan.novak',
            'password' => $legacy ? sha1($password) : Hash::make($password),
            'password_is_onetime' => $onetime,
            'member_id' => $memberId ?? Member::factory(),
        ]);
    }

    /** @return TestResponse<JsonResponse> */
    private function login(string $password = 'tajne-heslo', string $username = 'jan.novak'): TestResponse
    {
        return $this->postJson('/app/v1/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }
}
