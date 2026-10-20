<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\LoginLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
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

    public function test_it_no_longer_accepts_a_password_hashed_with_md5(): void
    {
        User::factory()->createOne([
            'login' => 'jan.novak',
            'password' => md5('tajne-heslo'),
            'password_is_onetime' => false,
        ]);

        $this->login()->assertStatus(422);
    }

    public function test_it_refuses_a_user_whose_member_is_locked(): void
    {
        $member = Member::factory()->createOne(['locked' => true]);
        $this->userWithPassword('tajne-heslo', memberId: $member->id);

        $this->login()
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.locked'));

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
