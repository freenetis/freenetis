<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Http\Middleware\ThrottleLoginAttempts;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * Omezení pokusů o přihlášení (P4). Stará verze nechá heslo zkoušet bez
 * konce; nová po pěti neúspěších na tentýž účet z téže adresy přestane
 * odpovídat, dokud neuplyne minuta.
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_after_five_failures_the_account_is_locked_out_for_a_while(): void
    {
        $this->user();
        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT);

        $response = $this->login('tajne-heslo');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', fn (string $message): bool => $message !== '');
        $response->assertJsonMissingPath('message');
        ContractSchema::assertMatches('envelope', $response->getContent());

        $this->assertFalse(auth()->check());
    }

    public function test_the_lockout_ends_when_its_time_is_up(): void
    {
        $this->user();
        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT);

        $this->travel(ThrottleLoginAttempts::LOCKOUT_SECONDS + 1)->seconds();

        $this->login('tajne-heslo')->assertOk();
    }

    public function test_a_successful_login_forgets_the_earlier_mistakes(): void
    {
        $this->user();
        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT - 1);
        $this->login('tajne-heslo')->assertOk();
        $this->postJson('/app/v1/logout');

        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT - 1);

        $this->login('tajne-heslo')->assertOk();
    }

    public function test_the_lockout_is_per_account_not_for_everyone_behind_the_address(): void
    {
        $this->user();
        $this->user('eva.svobodova');
        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT);

        $this->login('tajne-heslo', 'eva.svobodova')->assertOk();
    }

    public function test_one_address_trying_many_accounts_is_stopped_too(): void
    {
        $this->user();

        for ($attempt = 0; $attempt < ThrottleLoginAttempts::ATTEMPTS_PER_ADDRESS; $attempt++) {
            $this->login('jine-heslo', 'neznamy.'.$attempt)->assertStatus(422);
        }

        $this->login('tajne-heslo')->assertStatus(429);
    }

    public function test_the_login_case_does_not_give_extra_attempts(): void
    {
        $this->user();
        $this->failTimes(ThrottleLoginAttempts::ATTEMPTS_PER_ACCOUNT);

        $this->login('tajne-heslo', 'Jan.Novak')->assertStatus(429);
    }

    /**
     * Klíč počítadla musí snést jméno jakékoli délky.
     *
     * V produkci je cache v databázi a `cache.key` je `varchar(255)`;
     * dlouhé jméno by z odmítnutého přihlášení udělalo chybu serveru
     * a pokus by se ani nepočítal.
     */
    public function test_a_login_longer_than_the_cache_key_still_only_fails(): void
    {
        Config::set('cache.default', 'database');
        $this->user();

        $this->login('jine-heslo', str_repeat('a', 300))->assertStatus(422);
    }

    private function user(string $login = 'jan.novak'): void
    {
        User::factory()->createOne([
            'login' => $login,
            'password' => Hash::make('tajne-heslo'),
            'password_is_onetime' => false,
            'member_id' => Member::factory(),
        ]);
    }

    private function failTimes(int $times): void
    {
        for ($attempt = 0; $attempt < $times; $attempt++) {
            $this->login('jine-heslo')->assertStatus(422);
        }
    }

    /** @return TestResponse<JsonResponse> */
    private function login(string $password, string $username = 'jan.novak'): TestResponse
    {
        return $this->postJson('/app/v1/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }
}
