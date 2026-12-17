<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The conventions check fails the build over what no ready-made tool knows,
 * so it has to be shown that it really sees it.
 */
class ConventionsCheckTest extends TestCase
{
    private string $scratch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/freenetis-conventions-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->scratch));

        parent::tearDown();
    }

    public function test_it_measures_a_closure_as_well_as_a_method(): void
    {
        $body = str_repeat("    \$x = 1;\n", 45);
        $this->file('Domain/Long.php', "<?php\n\nnamespace App\\Domain;\n\nclass Long\n{\n    public function run(): void\n    {\n        \$f = function (): void {\n{$body}        };\n    }\n}\n");

        $this->assertStringContainsString('uzávěrka', $this->check());
    }

    public function test_it_sees_a_facade_written_out_in_full(): void
    {
        $this->file('Domain/Full.php', "<?php\n\nnamespace App\\Domain;\n\nclass Full\n{\n    public function run(): void\n    {\n        \\Illuminate\\Support\\Facades\\Session::get('user');\n    }\n}\n");

        $this->assertStringContainsString('Illuminate\Support\Facades\Session::', $this->check());
    }

    /** A controller reaches the database through models and relations, not through `DB`. */
    public function test_a_controller_may_ask_a_model_for_a_query(): void
    {
        $this->file('Http/Controllers/Probe.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Probe\n{\n    public function show(): void\n    {\n        User::query()->first();\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_it_sees_raw_sql_a_controller_writes_itself(): void
    {
        $this->file('Http/Controllers/Raw.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse Illuminate\\Support\\Facades\\DB;\n\nclass Raw\n{\n    public function show(): void\n    {\n        DB::table('users')->first();\n    }\n}\n");

        $this->assertStringContainsString('Facades\DB', $this->check());
    }

    public function test_a_controller_may_still_name_a_model_for_its_type_and_its_class(): void
    {
        $this->file('Http/Controllers/Typed.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Typed\n{\n    public function show(User \$user): string\n    {\n        return User::class;\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_it_sees_mysql_syntax_in_a_query(): void
    {
        $this->file('Domain/Queries/Old.php', "<?php\n\nnamespace App\\Domain\\Queries;\n\nclass Old\n{\n    public function sql(): string\n    {\n        return 'SELECT IFNULL(a, b) FROM t';\n    }\n}\n");

        $this->assertStringContainsString('IFNULL() je syntaxe MySQL', $this->check());
    }

    public function test_it_sees_mysql_syntax_in_a_query_that_has_a_variable_in_it(): void
    {
        $this->file('Domain/Queries/Built.php', "<?php\n\nnamespace App\\Domain\\Queries;\n\nclass Built\n{\n    public function sql(string \$table): string\n    {\n        return \"SELECT GROUP_CONCAT(name) FROM `{\$table}` LIMIT 0, 10\";\n    }\n}\n");

        $output = $this->check();

        $this->assertStringContainsString('GROUP_CONCAT()', $output);
        $this->assertStringContainsString('zpětný apostrof', $output);
        $this->assertStringContainsString('LIMIT a, b', $output);
    }

    /** `IF(` and a backtick are common in a sentence for a user; they are an error only in a query. */
    public function test_it_leaves_prose_alone(): void
    {
        $this->file('Domain/Prose.php', "<?php\n\nnamespace App\\Domain;\n\nclass Prose\n{\n    public function says(): string\n    {\n        return 'Rozhodni o tom v průvodci `freenetis:migrate-from-legacy`, IF(ten průvodce, doběhl, jinak znovu).';\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /** The conversion layer asks the old database, where this is the right syntax. */
    public function test_the_conversion_may_quote_an_identifier_the_mysql_way(): void
    {
        $this->file('Legacy/Checks/Asks.php', "<?php\n\nnamespace App\\Legacy\\Checks;\n\nclass Asks\n{\n    public function sql(): string\n    {\n        return 'SELECT COUNT(*) FROM `members` WHERE name COLLATE utf8_bin LIKE ?';\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /** The exception covers only what that connection needs, because `app/Legacy` writes raw SQL to Postgres too. */
    public function test_the_conversion_may_not_write_mysql_for_postgres(): void
    {
        $this->file('Legacy/Import/Writes.php', "<?php\n\nnamespace App\\Legacy\\Import;\n\nclass Writes\n{\n    public function sql(): string\n    {\n        return 'UPDATE accounts SET balance = IFNULL(s.total, 0) FROM s WHERE s.id = accounts.id';\n    }\n}\n");

        $this->assertStringContainsString('IFNULL() je syntaxe MySQL', $this->check());
    }

    public function test_it_sees_a_permission_named_outside_a_policy(): void
    {
        $this->file('Http/Controllers/Asks.php', $this->classAsking('App\\Http\\Controllers', "\$user->can('members.edit')"));

        $this->assertStringContainsString('oprávnění `members.edit` se jmenuje jen v app/Policies', $this->check());
    }

    #[DataProvider('waysToAskByName')]
    public function test_it_sees_every_way_a_permission_is_asked_by_name(string $call, string $permission): void
    {
        $this->file('Http/Resources/Asks.php', $this->classAsking('App\\Http\\Resources', $call));

        $this->assertStringContainsString("oprávnění `{$permission}`", $this->check());
    }

    /** @return array<string, array{string, string}> */
    public static function waysToAskByName(): array
    {
        return [
            'a nullsafe call' => ["\$user?->can('members.fees.view.own')", 'members.fees.view.own'],
            'cannot' => ["\$user->cannot('users.view')", 'users.view'],
            'one of several' => ["\$user->canAny(['users.view', 'users.edit'])", 'users.edit'],
            'the facade' => ["\\Illuminate\\Support\\Facades\\Gate::allows('vlans.vlan.view')", 'vlans.vlan.view'],
            'the facade for a user' => ["\\Illuminate\\Support\\Facades\\Gate::inspect('redirect.new')", 'redirect.new'],
            'the helper' => ["can('sms.edit')", 'sms.edit'],
        ];
    }

    public function test_a_policy_may_name_a_permission(): void
    {
        $this->file('Policies/ProbePolicy.php', $this->classAsking('App\\Policies', "\$user->can('members.edit')"));

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_asking_a_policy_method_is_fine_anywhere(): void
    {
        $this->file('Http/Controllers/Asks.php', $this->classAsking('App\\Http\\Controllers', "\$user->can('viewFees', \$user)"));

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /** The old listing layer keeps its names until it leaves, and only in the files the list holds. */
    public function test_the_controllers_of_the_old_layer_are_let_be(): void
    {
        $this->file(
            'Http/Controllers/Network/VlanController.php',
            $this->classAsking('App\\Http\\Controllers\\Network', "\$user->can('devices.view')"),
        );

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_a_route_may_not_name_a_permission_either(): void
    {
        $this->file('routes/app.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('members', fn (): null => null)->can('members.view');\n");

        $this->assertStringContainsString('oprávnění `members.view`', $this->check());
    }

    public function test_a_route_of_the_frontend_may_not_lead_to_the_external_api(): void
    {
        $this->file('routes/app.php', "<?php\n\nuse App\\Http\\Controllers\\Api\\MemberController;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('members', [MemberController::class, 'index']);\n");

        $this->assertStringContainsString('App\\Http\\Controllers\\Api\\MemberController', $this->check());
    }

    public function test_a_route_of_the_frontend_may_lead_to_its_own_agenda(): void
    {
        $this->file('routes/app.php', "<?php\n\nuse App\\Http\\Controllers\\Members\\MemberController;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('members', [MemberController::class, 'index']);\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /** The external API has routes of its own, which lead where they should. */
    public function test_another_route_file_may_lead_to_the_external_api(): void
    {
        $this->file('routes/api.php', "<?php\n\nuse App\\Http\\Controllers\\Api\\V1\\MemberController;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('members', [MemberController::class, 'index']);\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    private function classAsking(string $namespace, string $call): string
    {
        return "<?php\n\nnamespace {$namespace};\n\nclass Asks\n{\n    public function run(mixed \$user): mixed\n    {\n        return {$call};\n    }\n}\n";
    }

    private function file(string $path, string $contents): void
    {
        $full = $this->scratch.'/'.$path;

        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0o777, true);
        }

        file_put_contents($full, $contents);
    }

    private function check(): string
    {
        $output = [];
        exec(sprintf('php %s %s 2>&1', escapeshellarg(base_path('tools/check-conventions.php')), escapeshellarg($this->scratch)), $output);

        return implode("\n", $output);
    }
}
