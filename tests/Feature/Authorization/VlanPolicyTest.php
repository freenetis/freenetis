<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Legacy refuses every VLAN page while the networks module is off; the right is asked first. */
class VlanPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    /** @return array<string, array{string, string, bool}> ability, permission, whether it asks a record */
    public static function abilities(): array
    {
        return [
            'listing' => ['viewAny', 'vlans.vlan.view', false],
            'detail' => ['view', 'vlans.vlan.view', true],
            'new' => ['create', 'vlans.vlan.new', false],
            'edit' => ['update', 'vlans.vlan.edit', true],
            'delete' => ['forceDelete', 'vlans.vlan.delete', true],
        ];
    }

    #[DataProvider('abilities')]
    public function test_the_right_allows_it_while_the_module_runs(string $ability, string $permission, bool $record): void
    {
        $this->networks(true);

        $this->assertTrue($this->answer($ability, $permission, $record)->allowed());
    }

    #[DataProvider('abilities')]
    public function test_another_right_is_refused_without_saying_anything_of_the_module(string $ability, string $permission, bool $record): void
    {
        $this->networks(false);
        $other = $permission === 'vlans.vlan.view' ? 'vlans.vlan.edit' : 'vlans.vlan.view';

        $answer = $this->answer($ability, $other, $record);

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    #[DataProvider('abilities')]
    public function test_the_right_answers_404_while_the_module_is_off(string $ability, string $permission, bool $record): void
    {
        $this->networks(false);

        $this->assertSame(404, $this->answer($ability, $permission, $record)->status());
    }

    public function test_the_own_variant_of_a_right_gives_nothing(): void
    {
        $this->networks(true);

        $this->assertFalse($this->answer('update', 'vlans.vlan.edit.own', true)->allowed());
    }

    private function networks(bool $on): void
    {
        app(Settings::class)->set(Module::Networks->setting(), $on);
    }

    private function answer(string $ability, string $permission, bool $record): Response
    {
        return Gate::forUser($this->userWith($permission))->inspect($ability, $record ? Vlan::factory()->createOne() : Vlan::class);
    }
}
