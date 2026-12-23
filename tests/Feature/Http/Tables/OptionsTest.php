<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Options;
use App\Models\Enums\SelfCancel;
use App\Models\Enums\TicketState;
use App\Models\Enums\UserKind;
use App\Models\Ticket;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OptionsTest extends TestCase
{
    public function test_a_list_becomes_options_in_its_order(): void
    {
        $this->assertSame(
            [['value' => 3, 'label' => 'Vysoká'], ['value' => 1, 'label' => 'Nízká'], ['value' => 'x', 'label' => 'Jiná']],
            Options::from([3 => 'Vysoká', 1 => 'Nízká', 'x' => 'Jiná']),
        );
        $this->assertSame([], Options::from([]));
    }

    public function test_an_enum_gives_its_cases_with_translated_labels(): void
    {
        app()->setLocale('cs');
        $this->assertSame(
            [['value' => 1, 'label' => 'Hlavní'], ['value' => 2, 'label' => 'Vedlejší']],
            Options::from(UserKind::class),
        );

        app()->setLocale('en');
        $this->assertSame(
            [['value' => 1, 'label' => 'Main'], ['value' => 2, 'label' => 'Collateral']],
            Options::from(UserKind::class),
        );
    }

    /** A case without a tone sends no `tone` key, so the frontend draws its neutral badge. */
    public function test_a_tone_travels_only_with_a_case_that_has_one(): void
    {
        app()->setLocale('en');
        $options = Options::from(TicketState::class);

        $this->assertCount(count(TicketState::cases()), $options);
        $this->assertSame(['value' => 1, 'label' => 'New'], $options[0]);
        $this->assertContains(['value' => 3, 'label' => 'In progress', 'tone' => 'danger'], $options);
        $this->assertContains(['value' => 8, 'label' => 'Waiting', 'tone' => 'warning'], $options);
        $this->assertContains(['value' => 4, 'label' => 'Done', 'tone' => 'success'], $options);
        $this->assertContains(['value' => 2, 'label' => 'Planned', 'tone' => 'info'], $options);
    }

    /** @param  class-string  $source */
    #[DataProvider('sourcesWithoutLabels')]
    public function test_a_class_that_cannot_label_its_cases_is_refused(string $source): void
    {
        $this->expectException(InvalidArgumentException::class);

        Options::from($source);
    }

    /** @return array<string, array{class-string}> */
    public static function sourcesWithoutLabels(): array
    {
        return [
            'an enum that is not labelled' => [SelfCancel::class],
            'a class that is no enum' => [Ticket::class],
        ];
    }
}
