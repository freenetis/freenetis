<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Support\Uploads\UploadLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * `GET /app/v1/session` replaces the legacy `frontend/user_info`; the
 * frontend builds its menu, header and favourites from it.
 */
class SessionInfoTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_a_signed_in_user_can_ask_who_they_are(): void
    {
        $this->getJson('/app/v1/session')->assertUnauthorized();
    }

    public function test_it_tells_who_is_signed_in_with_the_keys_the_shell_reads(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne([
            'member_id' => $member->id,
            'login' => 'jan.novak',
            'pre_title' => 'Ing.',
            'name' => 'Jan',
            'middle_name' => null,
            'surname' => 'Novák',
            'post_title' => 'Ph.D.',
            'type' => 1,
        ]);

        $this->actingAs($user)->getJson('/app/v1/session')
            ->assertOk()
            ->assertJsonPath('_view.name', 'session')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.username', 'jan.novak')
            ->assertJsonPath('data.user_full_name', 'Ing. Jan Novák, Ph.D.')
            ->assertJsonPath('data.member_id', $member->id)
            ->assertJsonPath('data.user_type', 1)
            ->assertJsonPath('data.menu_badges', [])
            ->assertJsonPath('data.max_upload_size', app(UploadLimit::class)->bytes())
            ->assertJsonPath('data.landing', 'members/show/'.$member->id);
    }

    public function test_my_account_leads_to_the_members_first_account(): void
    {
        $user = User::factory()->createOne();
        $first = Account::factory()->createOne(['member_id' => $user->member_id]);
        Account::factory()->createOne(['member_id' => $user->member_id]);

        $this->actingAs($user)->getJson('/app/v1/session')
            ->assertJsonPath('data.member_account_id', $first->id);
    }

    /** The administrator of the installation belongs to no member: they land on their own detail. */
    public function test_a_user_of_no_member_lands_on_their_own_detail(): void
    {
        $user = User::factory()->createOne(['member_id' => null]);

        $answer = $this->actingAs($user)->getJson('/app/v1/session')
            ->assertOk()
            ->assertJsonPath('data.member_id', null)
            ->assertJsonPath('data.member_account_id', null)
            ->assertJsonPath('data.landing', 'users/show/'.$user->id);

        ContractSchema::assertMatches('session', json_encode(data_get(json_decode((string) $answer->getContent()), 'data')));
    }

    public function test_it_carries_only_the_users_own_favourites(): void
    {
        $user = User::factory()->createOne();
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'title' => 'Moje', 'page' => 'members/show_all']);
        UserFavouritePage::factory()->createOne(['title' => 'Cizí']);

        $this->actingAs($user)->getJson('/app/v1/session')
            ->assertJsonCount(1, 'data.favourites')
            ->assertJsonPath('data.favourites.0.title', 'Moje')
            ->assertJsonPath('data.favourites.0.default_page', false);
    }

    public function test_the_answer_has_the_shape_the_frontend_expects(): void
    {
        $answer = $this->actingAs(User::factory()->createOne())->getJson('/app/v1/session')->assertOk();

        ContractSchema::assertMatches('envelope', (string) $answer->getContent());
        // Not decoded to an array: an empty `menu_badges` must stay an object.
        ContractSchema::assertMatches('session', json_encode(data_get(json_decode((string) $answer->getContent()), 'data')));
    }

    public function test_the_first_post_can_get_its_csrf_cookie_without_signing_in(): void
    {
        $response = $this->get('/app/v1/csrf')->assertNoContent();

        $names = array_map(static fn (Cookie $cookie): string => $cookie->getName(), $response->headers->getCookies());

        $this->assertContains('XSRF-TOKEN', $names);
        $this->assertContains(config('session.cookie'), $names);
    }
}
