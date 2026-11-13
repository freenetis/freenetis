<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Acl\PermissionName;
use Database\Seeders\PermissionSeeder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Jméno oprávnění ze staré trojice (5.5, F2b.4).
 *
 * Katalog staví jednou skript u vývojáře (`docs/permissions/rules.py`),
 * převod běží u každé instalace znovu v PHP. Dvě implementace téhož
 * pravidla se rozejít můžou, a kdyby se rozešly, udělil by převod jména,
 * která v katalogu nejsou a žádná Policy je nekontroluje — proto se měří
 * proti sobě nad snímkem živých pravidel.
 */
class PermissionNameTest extends TestCase
{
    public function test_a_name_carries_the_section_and_the_value(): void
    {
        $this->assertSame('notifications.members.edit', PermissionName::of('Notifications_Controller', 'members', 'edit', false));
    }

    /** Sekce se vynechá jen tam, kde se s hodnotou kryje. */
    public function test_a_section_that_repeats_the_value_is_said_once(): void
    {
        $this->assertSame('members.edit', PermissionName::of('Members_Controller', 'members', 'edit', false));
        $this->assertSame('members.edit.own', PermissionName::of('Members_Controller', 'members', 'edit', true));
    }

    /** Překlep z dokumentace; pravidlo ho má odříznout stejně jako `rules.py`. */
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
     * Udělení se nesmí ztratit proto, že instalace má v `aco` hodnotu
     * mimo tvar `<akce>_<rozsah>`. Generátor katalogu tady dělá něco
     * jiného (uřízne poslední podtržítko) — v produkci taková hodnota
     * není, viz `PermissionName::action()`.
     */
    public function test_a_value_without_a_scope_is_the_action_itself(): void
    {
        $this->assertSame(['export', false], PermissionName::action('export'));
        $this->assertSame(['edit_everything', false], PermissionName::action('edit_everything'));
    }

    /**
     * Snímek nese akci a rozsah už rozdělené (`build.py` je dělí při
     * čtení), takže se tu měří obojí: že PHP rozdělí stejnou hodnotu
     * stejně a že jméno z ní složené katalog zná.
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
