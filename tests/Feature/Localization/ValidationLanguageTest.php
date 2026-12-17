<?php

declare(strict_types=1);

namespace Tests\Feature\Localization;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Validation messages in Czech. Without them a rule without a frontend
 * token, and a refused login, reached a Czech reader in English.
 */
class ValidationLanguageTest extends TestCase
{
    public function test_every_rule_the_framework_knows_has_a_czech_message(): void
    {
        $framework = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $czech = require lang_path('cs/validation.php');

        $this->assertIsArray($framework);
        $this->assertIsArray($czech);

        $missing = array_diff(
            array_keys(Arr::dot(Arr::except($framework, ['custom', 'attributes']))),
            array_keys(Arr::dot(Arr::except($czech, ['custom', 'attributes']))),
        );

        $this->assertSame([], array_values($missing));
    }

    public function test_a_message_names_the_field_the_way_the_form_labels_it(): void
    {
        app()->setLocale('cs');

        $errors = Validator::make(['name' => 'ab'], ['name' => 'required|string|min:3'])->errors();

        $this->assertSame('Pole Jméno musí obsahovat min. 3 znaků.', $errors->first('name'));
    }

    public function test_a_refused_login_says_why_in_czech(): void
    {
        $response = $this->withHeader('Accept-Language', 'cs')->postJson('/app/v1/login', []);

        $response->assertUnprocessable();
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', 'Pole Uživatelské jméno musí být vyplněno. (a ještě 1 chyba)');

        // The sentence belongs in the envelope or the frontend will not read it;
        // errors per field are useless here, the screen shows one sentence.
        $response->assertJsonMissingPath('message');
        $response->assertJsonMissingPath('errors');
    }

    public function test_english_stays_english(): void
    {
        $this->withHeader('Accept-Language', 'en')
            ->postJson('/app/v1/login', [])
            ->assertJsonPath('data.message', 'The Username field is required. (and 1 more error)');
    }
}
