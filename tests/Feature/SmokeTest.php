<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Guards only that the application boots and answers; a test of the root's
 * own behaviour replaces it once the root has one.
 */
class SmokeTest extends TestCase
{
    public function test_the_application_boots_and_answers(): void
    {
        $this->get('/')->assertSuccessful();
    }
}
