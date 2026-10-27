<?php

declare(strict_types=1);

use App\Domain\Dashboard\DashboardLayout;

it('keeps the order and the hidden flags it was given', function (): void {
    $layout = DashboardLayout::fromArray(['widgets' => [
        ['id' => 'monitoring', 'hidden' => false],
        ['id' => 'favourite_pages', 'hidden' => true],
    ]]);

    expect($layout->position('favourite_pages'))->toBe(1)
        ->and($layout->hides('favourite_pages'))->toBeTrue()
        ->and($layout->hides('monitoring'))->toBeFalse();
});

it('drops what it cannot read instead of failing the dashboard', function (): void {
    $layout = DashboardLayout::fromArray(['widgets' => [
        'nonsense',
        ['hidden' => true],
        ['id' => 42],
        ['id' => 'favourite_pages', 'hidden' => 'yes'],
    ]]);

    expect($layout->widgets)->toBe([['id' => 'favourite_pages', 'hidden' => false]]);
});

it('keeps the first of two entries for the same widget', function (): void {
    $layout = DashboardLayout::fromArray(['widgets' => [
        ['id' => 'favourite_pages', 'hidden' => true],
        ['id' => 'favourite_pages', 'hidden' => false],
    ]]);

    expect($layout->widgets)->toHaveCount(1)
        ->and($layout->hides('favourite_pages'))->toBeTrue();
});

it('says nothing about a widget it does not know', function (): void {
    expect(DashboardLayout::empty()->position('favourite_pages'))->toBeNull()
        ->and(DashboardLayout::empty()->hides('favourite_pages'))->toBeFalse();
});

it('stores the version of its shape', function (): void {
    expect(DashboardLayout::empty()->toArray())->toBe(['v' => 1, 'widgets' => []]);
});
