<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConnectionSettingsTest extends TestCase
{
    /** Compiling a listing took longer than running it. */
    public function test_the_application_does_not_have_its_queries_compiled(): void
    {
        $this->assertSame('off', DB::scalar('SHOW jit'));
    }
}
