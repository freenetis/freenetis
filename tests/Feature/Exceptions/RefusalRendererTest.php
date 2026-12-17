<?php

declare(strict_types=1);

namespace Tests\Feature\Exceptions;

use App\Exceptions\Conflict;
use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * A refusal on `/app` is one translated sentence: the general one for its
 * status, or the reason a Policy or the domain sent on purpose.
 */
class RefusalRendererTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array GENERAL = [
        'cs' => [
            403 => 'K tomuhle nemáte oprávnění.',
            404 => 'Záznam neexistuje.',
            409 => 'Operaci nejde provést, protože se záznam mezitím změnil nebo na něm něco závisí.',
        ],
        'en' => [
            403 => 'You are not allowed to do this.',
            404 => 'The record does not exist.',
            409 => 'The operation cannot be done because the record has changed meanwhile or something depends on it.',
        ],
    ];

    #[DataProvider('refusals')]
    public function test_a_refusal_carries_the_general_text_in_the_readers_language(int $status, string $language): void
    {
        Route::get('app/v1/test-refusal', static fn () => abort($status, 'What the framework would say.'))
            ->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/app/v1/test-refusal?lang='.$language)
            ->assertStatus($status)
            ->assertExactJson(['message' => self::GENERAL[$language][$status]]);
    }

    /** @return array<string, array{int, string}> */
    public static function refusals(): array
    {
        $cases = [];

        foreach (['cs', 'en'] as $language) {
            foreach ([403, 404, 409] as $status) {
                $cases["{$status} in {$language}"] = [$status, $language];
            }
        }

        return $cases;
    }

    public function test_the_language_comes_from_the_header_as_well(): void
    {
        Route::get('app/v1/test-refusal', static fn () => abort(403))->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/app/v1/test-refusal', ['Accept-Language' => 'cs'])->assertExactJson(['message' => self::GENERAL['cs'][403]]);
        $this->getJson('/app/v1/test-refusal', ['Accept-Language' => 'en'])->assertExactJson(['message' => self::GENERAL['en'][403]]);
    }

    /** A request that does not ask for JSON is answered in JSON too, because the frontend reads nothing else. */
    public function test_a_refusal_is_json_whatever_the_request_accepts(): void
    {
        Route::get('app/v1/test-refusal', static fn () => abort(404))->withoutAuthorization('a throwaway route of a test');

        $this->get('/app/v1/test-refusal?lang=en')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => self::GENERAL['en'][404]]);
    }

    public function test_a_route_refused_by_a_policy_says_the_general_text_and_not_the_frameworks(): void
    {
        $this->read('/app/v1/members/'.$this->member()->id, 'en', $this->userWith())
            ->assertForbidden()
            ->assertExactJson(['message' => self::GENERAL['en'][403]]);
    }

    /** The framework's 404 names the model class and its id, which is nobody's business. */
    public function test_a_missing_record_never_names_its_model(): void
    {
        $answer = $this->read('/app/v1/members/987654', 'en', $this->userWith('members.view'))
            ->assertNotFound()
            ->assertExactJson(['message' => self::GENERAL['en'][404]]);

        $this->assertStringNotContainsString('Member', (string) $answer->getContent());
        $this->assertStringNotContainsString('987654', (string) $answer->getContent());
        $this->assertStringNotContainsString('App\\\\Models', (string) $answer->getContent());
    }

    public function test_an_address_nothing_serves_says_the_general_text_too(): void
    {
        $this->getJson('/app/v1/nothing-lives-here?lang=cs')
            ->assertNotFound()
            ->assertExactJson(['message' => self::GENERAL['cs'][404]]);
    }

    /** A Policy that gives a reason of its own means the reader to see it. */
    public function test_the_reason_a_policy_gives_passes_through(): void
    {
        Route::get('app/v1/test-refusal', static function (): void {
            Response::deny('Člen má nezaplacený dluh.')->authorize();
        })->withoutAuthorization('a throwaway route of a test');

        Route::get('app/v1/test-missing', static function (): void {
            Response::denyAsNotFound('Tuhle část člen nemá.')->authorize();
        })->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/app/v1/test-refusal?lang=en')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Člen má nezaplacený dluh.']);
        $this->getJson('/app/v1/test-missing?lang=en')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Tuhle část člen nemá.']);
    }

    /** A refusal without a reason carries the framework's English sentence, which is not a reason. */
    public function test_a_refusal_without_a_reason_is_not_passed_on(): void
    {
        Route::get('app/v1/test-refusal', static function (): never {
            throw new AuthorizationException;
        })->withoutAuthorization('a throwaway route of a test');

        Route::get('app/v1/test-missing', static function (): void {
            Response::denyAsNotFound()->authorize();
        })->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/app/v1/test-refusal?lang=cs')->assertForbidden()->assertExactJson(['message' => self::GENERAL['cs'][403]]);
        $this->getJson('/app/v1/test-missing?lang=cs')->assertNotFound()->assertExactJson(['message' => self::GENERAL['cs'][404]]);
    }

    public function test_the_reason_of_a_conflict_passes_through(): void
    {
        Route::put('app/v1/test-conflict', static function (): never {
            throw new Conflict('Záznam mezitím upravil někdo jiný.');
        })->withoutAuthorization('a throwaway route of a test');

        $this->putJson('/app/v1/test-conflict?lang=en')
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Záznam mezitím upravil někdo jiný.']);
    }

    /** Only the domain's own exception carries a reason; any other 409 gets the general text. */
    public function test_a_conflict_of_another_kind_says_the_general_text(): void
    {
        Route::put('app/v1/test-conflict', static function (): never {
            throw new HttpException(409, 'Duplicate entry for key users_login_unique');
        })->withoutAuthorization('a throwaway route of a test');

        $this->putJson('/app/v1/test-conflict?lang=en')
            ->assertStatus(409)
            ->assertExactJson(['message' => self::GENERAL['en'][409]]);
    }

    /** A 400 is an error of the program and a 401 is the frontend's cue to sign in, so both stay as they are. */
    #[DataProvider('statusesLeftAlone')]
    public function test_other_statuses_are_left_alone(int $status): void
    {
        Route::get('app/v1/test-refusal', static fn () => abort($status, 'Requested page size is not offered.'))
            ->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/app/v1/test-refusal?lang=cs')
            ->assertStatus($status)
            ->assertJsonPath('message', 'Requested page size is not offered.');
    }

    /** @return array<string, array{int}> */
    public static function statusesLeftAlone(): array
    {
        return ['a 400' => [400], 'a 410' => [410], 'a 422' => [422], 'a 429' => [429]];
    }

    public function test_a_guest_is_still_told_to_sign_in(): void
    {
        $this->getJson('/app/v1/members/1?lang=cs')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
    }

    #[DataProvider('refusals')]
    public function test_a_route_outside_the_frontend_surface_is_untouched(int $status, string $language): void
    {
        Route::get('machine/v1/test-refusal', static fn () => abort($status, 'What the framework would say.'))
            ->withoutAuthorization('a throwaway route of a test');
        Route::get('application/test-refusal', static fn () => abort($status, 'What the framework would say.'))
            ->withoutAuthorization('a throwaway route of a test');

        foreach (['machine/v1', 'application'] as $surface) {
            $this->getJson("/{$surface}/test-refusal?lang={$language}")
                ->assertStatus($status)
                ->assertJsonPath('message', 'What the framework would say.');
        }
    }

    public function test_a_missing_record_outside_the_frontend_surface_keeps_the_frameworks_answer(): void
    {
        Route::middleware('web')->get('machine/v1/test-members/{member}', static fn (Member $member): array => ['id' => $member->id])
            ->withoutAuthorization('a throwaway route of a test');

        $this->getJson('/machine/v1/test-members/987654')
            ->assertNotFound()
            ->assertJsonMissing(['message' => self::GENERAL['en'][404]])
            ->assertJsonMissing(['message' => self::GENERAL['cs'][404]]);
    }

    /** @return TestResponse<JsonResponse> */
    private function read(string $uri, string $language, User $reader): TestResponse
    {
        return $this->actingAs($reader)->getJson($uri.'?lang='.$language);
    }
}
