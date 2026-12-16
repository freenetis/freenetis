<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Dashboard\DashboardLayout;
use PHPUnit\Framework\TestCase;

final class DashboardLayoutTest extends TestCase
{
    public function test_it_keeps_the_order_and_the_hidden_flags_it_was_given(): void
    {
        $layout = DashboardLayout::fromArray(['widgets' => [
            ['id' => 'monitoring', 'hidden' => false],
            ['id' => 'favourite_pages', 'hidden' => true],
        ]]);

        $this->assertSame(1, $layout->position('favourite_pages'));
        $this->assertTrue($layout->hides('favourite_pages'));
        $this->assertFalse($layout->hides('monitoring'));
    }

    public function test_it_drops_what_it_cannot_read_instead_of_failing_the_dashboard(): void
    {
        $layout = DashboardLayout::fromArray(['widgets' => [
            'nonsense',
            ['hidden' => true],
            ['id' => 42],
            ['id' => 'favourite_pages', 'hidden' => 'yes'],
        ]]);

        $this->assertSame([['id' => 'favourite_pages', 'hidden' => false]], $layout->widgets);
    }

    public function test_it_keeps_the_first_of_two_entries_for_the_same_widget(): void
    {
        $layout = DashboardLayout::fromArray(['widgets' => [
            ['id' => 'favourite_pages', 'hidden' => true],
            ['id' => 'favourite_pages', 'hidden' => false],
        ]]);

        $this->assertCount(1, $layout->widgets);
        $this->assertTrue($layout->hides('favourite_pages'));
    }

    public function test_it_says_nothing_about_a_widget_it_does_not_know(): void
    {
        $this->assertNull(DashboardLayout::empty()->position('favourite_pages'));
        $this->assertFalse(DashboardLayout::empty()->hides('favourite_pages'));
    }

    public function test_it_stores_the_version_of_its_shape(): void
    {
        $this->assertSame(['v' => 1, 'widgets' => []], DashboardLayout::empty()->toArray());
    }
}
