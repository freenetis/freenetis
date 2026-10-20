<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Vzor, podle kterého vzniknou ostatní Policy (5.5). Podstatné je to, co
 * stará verze nezaručovala: kdo má právo jen na vlastní záznam, na cizí
 * nedosáhne — a nejde to obejít tím, že se zapomene předat `$member_id`,
 * protože záznam je argument.
 */
class MemberPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_with_rights_to_all_records_may_edit_a_stranger(): void
    {
        $user = $this->userWith('members.edit');

        $this->assertTrue($user->can('update', Member::factory()->createOne()));
    }

    public function test_a_user_with_rights_to_own_records_may_edit_their_own(): void
    {
        $user = $this->userWith('members.edit.own');

        $own = Member::query()->findOrFail($user->member_id);

        $this->assertTrue($user->can('update', $own));
    }

    public function test_a_user_with_rights_to_own_records_may_not_edit_a_stranger(): void
    {
        $user = $this->userWith('members.edit.own');

        $this->assertFalse($user->can('update', Member::factory()->createOne()));
    }

    public function test_a_user_without_the_permission_may_not_edit_even_their_own(): void
    {
        $user = $this->userWith('members.view');

        $own = Member::query()->findOrFail($user->member_id);

        $this->assertFalse($user->can('update', $own));
    }

    public function test_viewing_a_list_asks_only_for_the_permission(): void
    {
        $this->assertTrue($this->userWith('members.view')->can('viewAny', Member::class));
        $this->assertFalse($this->userWith('members.edit')->can('viewAny', Member::class));
    }

    private function userWith(string ...$permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->createOne(['member_id' => Member::factory()]);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $user->givePermissionTo($permissions);

        return $user;
    }
}
