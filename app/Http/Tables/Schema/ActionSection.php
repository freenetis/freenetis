<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

/** Under which heading an action stands in the menu of a record's page; the menu has them in the order of the cases. */
enum ActionSection: string
{
    case Record = 'record';
    case Access = 'access';
    case Membership = 'membership';
    case Archive = 'archive';

    /** @return array{name: string, label: string, order: int} */
    public function toMeta(): array
    {
        return ['name' => $this->value, 'label' => $this->label(), 'order' => (int) array_search($this, self::cases(), true)];
    }

    private function label(): string
    {
        return (string) __("tables.sections.{$this->value}");
    }
}
