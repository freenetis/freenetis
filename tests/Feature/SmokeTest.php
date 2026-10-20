<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Dokud nepřijde první portovaná doména, hlídá tenhle test jedinou věc: že
 * aplikace nabootuje a odpoví. Jakmile bude mít kořen vlastní chování,
 * nahradí ho test toho chování.
 */
class SmokeTest extends TestCase
{
    public function test_the_application_boots_and_answers(): void
    {
        $this->get('/')->assertSuccessful();
    }
}
