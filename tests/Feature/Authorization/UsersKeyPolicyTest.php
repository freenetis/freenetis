<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class UsersKeyPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    #[DataProvider('rights')]
    public function test_a_key_is_changed_by_the_right_to_any_or_to_ones_own(string $ability, string $permission): void
    {
        $key = UsersKey::factory()->createOne();
        $own = $this->userWith($permission.'.own');
        $relative = User::factory()->createOne(['member_id' => $own->member_id]);
        $stranger = $this->userWith();

        $this->assertTrue($this->userWith($permission)->can($ability, [$key, $stranger]));
        $this->assertTrue($own->can($ability, [$key, $relative]));
        $this->assertFalse($own->can($ability, [$key, $stranger]));
        $this->assertFalse($this->userWith('users.view')->can($ability, [$key, $stranger]));
        $this->assertFalse($this->userWith($permission)->can($ability, [$key, $this->userWith('aro_groups.aro_group.edit')]), 'The owner may more.');

        $stranger->delete();
        $this->assertFalse($this->userWith($permission)->can($ability, [$key, $stranger]));
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'update' => ['update', 'users.keys.edit'],
            'delete' => ['delete', 'users.keys.delete'],
            'delete by the right to add, as the old version' => ['delete', 'users.keys.new'],
        ];
    }
}
