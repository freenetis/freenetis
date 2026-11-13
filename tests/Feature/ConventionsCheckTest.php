<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Kontrola konvencí (kapitola 6) hlídá, co žádný hotový nástroj nezná,
 * a shazuje build — takže musí být vidět, že opravdu vidí.
 *
 * Měřila jen `ClassMethod` a porovnávala jména tříd tak, jak jsou
 * napsaná: dlouhá uzávěrka, plně kvalifikované jméno fasády a dotaz
 * modelem v controlleru jí tím procházely.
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

    public function test_it_sees_a_query_a_controller_asks_a_model_for(): void
    {
        $this->file('Http/Controllers/Probe.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Probe\n{\n    public function show(): void\n    {\n        User::query()->first();\n    }\n}\n");

        $this->assertStringContainsString('App\Models\User::', $this->check());
    }

    public function test_a_controller_may_still_name_a_model_for_its_type_and_its_class(): void
    {
        $this->file('Http/Controllers/Typed.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Typed\n{\n    public function show(User \$user): string\n    {\n        return User::class;\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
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
