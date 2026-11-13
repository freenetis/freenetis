<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Auth\ChangeOneTimePassword;
use App\Models\LoginLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * Jednorázové heslo **nepřihlašuje**. Stará verze si do session uloží jen
 * povolení heslo změnit (`onetime_username`) a odpoví frontendu pokynem
 * `password_change_required` (`controllers/login.php:84`).
 */
class OneTimePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_does_not_log_in_a_user_with_a_one_time_password(): void
    {
        $user = $this->userWithOneTimePassword();

        $this->login()
            ->assertOk()
            ->assertJsonPath('password_change_required', true);

        $this->assertFalse(auth()->check());
        $this->assertFalse(LoginLog::query()->where('user_id', $user->id)->exists());
    }

    /**
     * Odmítnutá změna je odmítnutí jako každé jiné — `statesbox` se zprávou
     * v obálce, ne věta napsaná po svém, kterou frontend nepřečte.
     */
    public function test_a_refused_change_is_a_refusal_like_any_other(): void
    {
        $this->userWithOneTimePassword();

        $response = $this->changePassword();

        $response->assertStatus(403);
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', __('auth.denied'));
        ContractSchema::assertMatches('envelope', $response->getContent());
    }

    /**
     * Pravidlo, které neprošlo, je odmítnutí taky — a svou větu si nese
     * s sebou: obrazovka ukazuje jednu, ne chyby po polích.
     */
    public function test_a_rule_that_did_not_pass_refuses_the_same_way(): void
    {
        $this->userWithOneTimePassword();
        $this->login();

        $response = $this->changePassword('nove-heslo', 'jine-heslo');

        $response->assertStatus(422);
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', fn (string $message): bool => $message !== '');
        $response->assertJsonMissingPath('message');
        ContractSchema::assertMatches('envelope', $response->getContent());
    }

    public function test_it_changes_the_password_and_clears_the_one_time_flag(): void
    {
        $user = $this->userWithOneTimePassword();
        $this->login();

        $this->changePassword()->assertOk();

        $user->refresh();

        $this->assertFalse($user->password_is_onetime);
        $this->assertTrue(Hash::check('nove-heslo', (string) $user->password));
    }

    public function test_it_lets_the_user_in_with_the_new_password_afterwards(): void
    {
        $this->userWithOneTimePassword();
        $this->login();
        $this->changePassword();

        $this->login('nove-heslo')->assertOk();

        $this->assertTrue(auth()->check());
    }

    public function test_it_refuses_a_change_without_the_login_that_permits_it(): void
    {
        $this->userWithOneTimePassword();

        $this->changePassword()->assertStatus(403);
    }

    public function test_it_refuses_a_change_when_the_two_passwords_differ(): void
    {
        $this->userWithOneTimePassword();
        $this->login();

        $this->changePassword(confirmation: 'jine-heslo')->assertStatus(422);
    }

    /** Stará verze povolení po hodině zahodí (`controllers/login.php:238`). */
    public function test_it_refuses_a_change_an_hour_after_the_login_that_permits_it(): void
    {
        $this->userWithOneTimePassword();
        $this->login();

        $this->travel(ChangeOneTimePassword::GRANT_SECONDS + 1)->seconds();

        $this->changePassword()->assertStatus(403);
    }

    public function test_the_permission_is_spent_by_the_change_it_allowed(): void
    {
        $this->userWithOneTimePassword();
        $this->login();
        $this->changePassword()->assertOk();

        $this->changePassword('jeste-jine-heslo')->assertStatus(403);
    }

    private function userWithOneTimePassword(string $password = 'docasne'): User
    {
        return User::factory()->createOne([
            'login' => 'jan.novak',
            'password' => Hash::make($password),
            'password_is_onetime' => true,
            'member_id' => Member::factory(),
        ]);
    }

    /** @return TestResponse<JsonResponse> */
    private function login(string $password = 'docasne'): TestResponse
    {
        return $this->postJson('/app/v1/login', [
            'username' => 'jan.novak',
            'password' => $password,
        ]);
    }

    /** @return TestResponse<JsonResponse> */
    private function changePassword(string $password = 'nove-heslo', ?string $confirmation = null): TestResponse
    {
        return $this->postJson('/app/v1/password/one-time', [
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ]);
    }
}
