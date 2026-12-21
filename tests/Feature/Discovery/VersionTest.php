<?php

declare(strict_types=1);

namespace Tests\Feature\Discovery;

use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Version\AppContract;
use App\Support\Version\ProductVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * `GET /version` tells the frontend that it and the backend are a working
 * pair, and tells a foreign caller what the server offers.
 */
class VersionTest extends TestCase
{
    use RefreshDatabase, RunsAsMaintenance;

    public function test_anyone_may_ask_and_no_session_is_started_for_it(): void
    {
        $this->version()
            ->assertOk()
            ->assertJsonPath('product', 'freenetis')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_it_says_which_product_version_and_contract_it_speaks(): void
    {
        $this->version()
            ->assertJsonPath('version', ProductVersion::NUMBER)
            ->assertJsonPath('app_api.current', 'v1')
            ->assertJsonPath('app_api.contract', AppContract::VERSION);
    }

    public function test_it_names_the_build_the_image_was_made_from(): void
    {
        config(['freenetis.build' => 'be577199']);

        $this->version()->assertJsonPath('build', 'be577199');
    }

    public function test_a_development_build_has_no_build_to_name(): void
    {
        config(['freenetis.build' => null]);

        $this->version()->assertJsonPath('build', null);
    }

    public function test_a_module_is_reported_off_while_what_it_stands_on_is_off(): void
    {
        $settings = app(Settings::class);
        foreach ([Module::Monitoring, Module::Email, Module::Notification] as $module) {
            $settings->set($module->setting(), true);
        }
        $settings->set(Module::Networks->setting(), false);

        $this->version()
            ->assertJsonPath('modules.monitoring', false)
            ->assertJsonPath('modules.email', true);
    }

    public function test_it_still_answers_while_the_settings_cannot_be_read(): void
    {
        Schema::drop('settings');

        $this->version()
            ->assertOk()
            ->assertJsonPath('modules', null)
            ->assertJsonPath('version', ProductVersion::NUMBER);
    }

    public function test_it_lists_the_languages_the_backend_speaks(): void
    {
        $this->version()->assertJsonPath('locales', ['cs', 'en']);
    }

    public function test_nothing_is_announced_before_it_exists(): void
    {
        $this->version()
            ->assertJsonPath('capabilities.push', false)
            ->assertJsonPath('capabilities.webauthn', false);
    }

    public function test_a_cache_may_not_serve_it_without_asking(): void
    {
        $this->assertStringContainsString(
            'no-cache',
            (string) $this->version()->headers->get('Cache-Control'),
        );
    }

    /** @return TestResponse<JsonResponse> */
    private function version(): TestResponse
    {
        return $this->getJson('/version');
    }
}
