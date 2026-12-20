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

/**
 * Legacy refuses every VLAN page while the networks module is off; the right is asked first. Archiving keeps the
 * legacy `delete`; the archive is seen, restored from and deleted from for good by rights of the new version.
 */
class VlanPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    /** @return array<string, array{string, list<string>, string|null}> ability, permissions, the record it asks */
    public static function abilities(): array
    {
        return [
            'listing' => ['viewAny', ['vlans.vlan.view'], null],
            'detail' => ['view', ['vlans.vlan.view'], 'live'],
            'archived detail' => ['view', ['vlans.vlan.view', 'vlans.vlan.view_archived'], 'archived'],
            'new' => ['create', ['vlans.vlan.new'], null],
            'edit' => ['update', ['vlans.vlan.edit'], 'live'],
            'archive' => ['delete', ['vlans.vlan.delete'], 'live'],
            'archive listing' => ['viewTrashed', ['vlans.vlan.view', 'vlans.vlan.view_archived'], null],
            'restore' => ['restore', ['vlans.vlan.view', 'vlans.vlan.view_archived', 'vlans.vlan.restore'], 'archived'],
            'delete' => ['forceDelete', ['vlans.vlan.view', 'vlans.vlan.view_archived', 'vlans.vlan.delete_permanently'], 'archived'],
        ];
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('abilities')]
    public function test_the_right_allows_it_while_the_module_runs(string $ability, array $permissions, ?string $record): void
    {
        $this->networks(true);

        $this->assertTrue($this->answer($ability, $permissions, $record)->allowed());
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('abilities')]
    public function test_another_right_is_refused_without_saying_anything_of_the_module(string $ability, array $permissions, ?string $record): void
    {
        $this->networks(false);
        $answer = $this->answer($ability, ['members.view'], $record);

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('abilities')]
    public function test_the_right_answers_404_while_the_module_is_off(string $ability, array $permissions, ?string $record): void
    {
        $this->networks(false);

        $this->assertSame(404, $this->answer($ability, $permissions, $record)->status());
    }

    public function test_the_own_variant_of_a_right_gives_nothing(): void
    {
        $this->networks(true);

        $this->assertFalse($this->answer('update', ['vlans.vlan.edit.own'], 'live')->allowed());
    }

    /** @return array<string, array{string, list<string>, string}> */
    public static function wrongState(): array
    {
        $all = ['vlans.vlan.view', 'vlans.vlan.edit', 'vlans.vlan.delete', 'vlans.vlan.view_archived', 'vlans.vlan.restore', 'vlans.vlan.delete_permanently'];

        return [
            'an archived VLAN is not edited' => ['update', $all, 'archived'],
            'an archived VLAN is not archived again' => ['delete', $all, 'archived'],
            'a VLAN in use is not restored' => ['restore', $all, 'live'],
            'a VLAN in use is not deleted for good' => ['forceDelete', $all, 'live'],
            'an archived VLAN is not there without the archive' => ['view', ['vlans.vlan.view'], 'archived'],
        ];
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('wrongState')]
    public function test_a_vlan_in_the_wrong_state_is_not_there(string $ability, array $permissions, string $record): void
    {
        $this->networks(true);

        $this->assertSame(404, $this->answer($ability, $permissions, $record)->status());
    }

    /** @return array<string, array{string, list<string>}> */
    public static function withoutTheArchive(): array
    {
        return [
            'restore' => ['restore', ['vlans.vlan.view', 'vlans.vlan.restore']],
            'delete' => ['forceDelete', ['vlans.vlan.view', 'vlans.vlan.delete_permanently']],
        ];
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('withoutTheArchive')]
    public function test_who_does_not_see_the_archive_neither_restores_nor_deletes_from_it(string $ability, array $permissions): void
    {
        $this->networks(true);

        $answer = $this->answer($ability, $permissions, 'archived');

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    private function networks(bool $on): void
    {
        app(Settings::class)->set(Module::Networks->setting(), $on);
    }

    /** @param  list<string>  $permissions */
    private function answer(string $ability, array $permissions, ?string $record): Response
    {
        $subject = match ($record) {
            null => Vlan::class,
            'archived' => tap(Vlan::factory()->createOne())->delete(),
            default => Vlan::factory()->createOne(),
        };

        return Gate::forUser($this->userWith(...$permissions))->inspect($ability, $subject);
    }
}
