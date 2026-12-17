<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Acl\PermissionName;
use Database\Seeders\PermissionSeeder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A permission name from the legacy triple.
 *
 * A developer's script builds the catalogue once (`docs/permissions/rules.py`);
 * the conversion runs the same rule in PHP at every installation. If the
 * two drifted, the conversion would grant names no policy checks, so they
 * are measured against each other over a snapshot of live rules.
 */
class PermissionNameTest extends TestCase
{
    public function test_a_name_carries_the_section_and_the_value(): void
    {
        $this->assertSame('notifications.members.edit', PermissionName::of('Notifications_Controller', 'members', 'edit', false));
    }

    /** The section is left out only where it equals the value. */
    public function test_a_section_that_repeats_the_value_is_said_once(): void
    {
        $this->assertSame('members.edit', PermissionName::of('Members_Controller', 'members', 'edit', false));
        $this->assertSame('members.edit.own', PermissionName::of('Members_Controller', 'members', 'edit', true));
    }

    /** A typo from the documentation; the rule must cut it as `rules.py` does. */
    public function test_a_misspelled_controller_is_read_as_a_controller(): void
    {
        $this->assertSame('dns.view', PermissionName::of('Dns_Contoller', 'dns', 'view', false));
    }

    public function test_the_action_says_whether_it_is_about_ones_own_records(): void
    {
        $this->assertSame(['view', false], PermissionName::action('view_all'));
        $this->assertSame(['view', true], PermissionName::action('view_own'));
    }

    /**
     * A grant must not be lost because an installation has an `aco` value
     * outside `<action>_<scope>`. The catalogue generator cuts at the last
     * underscore instead; production has no such value, see
     * `PermissionName::action()`.
     */
    public function test_a_value_without_a_scope_is_the_action_itself(): void
    {
        $this->assertSame(['export', false], PermissionName::action('export'));
        $this->assertSame(['edit_everything', false], PermissionName::action('edit_everything'));
    }

    /**
     * The snapshot carries action and scope already split (by `build.py`), so
     * this measures both that PHP splits the same value the same way and that
     * the catalogue knows the name built from it.
     */
    public function test_every_rule_in_production_names_a_permission_the_catalogue_holds(): void
    {
        $catalogue = array_flip((new PermissionSeeder)->catalogue());
        $snapshot = json_decode((string) file_get_contents(__DIR__.'/../../docs/permissions/legacy-acl.json'), true);

        $this->assertIsArray($snapshot);
        $this->assertIsArray($snapshot['granted'] ?? null);
        $this->assertNotEmpty($snapshot['granted']);

        $missing = [];

        foreach ($snapshot['granted'] as $rule) {
            $this->assertIsArray($rule);
            $name = PermissionName::of(
                $this->text($rule, 'section'),
                $this->text($rule, 'value'),
                $this->text($rule, 'action'),
                ($rule['own'] ?? null) === true,
            );

            $own = ($rule['own'] ?? null) === true;
            $this->assertSame(
                [$this->text($rule, 'action'), $own],
                PermissionName::action($this->text($rule, 'action').($own ? '_own' : '_all')),
            );

            if (! isset($catalogue[$name])) {
                $missing[$name] = true;
            }
        }

        $this->assertSame([], array_keys($missing));
    }

    /** @param  array<mixed>  $rule */
    private function text(array $rule, string $key): string
    {
        $value = $rule[$key] ?? null;

        return is_string($value) ? $value : throw new RuntimeException("Snímek pravidel nemá u `{$key}` text.");
    }
}
