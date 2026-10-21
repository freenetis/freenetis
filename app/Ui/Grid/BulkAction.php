<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;

/** Akce nad vybranými řádky. V celé aplikaci je jich dnes pět. */
final class BulkAction implements UiPayload
{
    private ?string $confirm = null;

    private ?string $icon = null;

    public function __construct(
        public readonly string $target,
        public readonly string $label,
    ) {}

    public function confirm(string $question): self
    {
        $this->confirm = $question;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'uri' => $this->target,
            'url' => $this->target,
            'label' => $this->label,
            'img' => $this->icon,
            'confirm' => $this->confirm,
            'options' => [],
        ];
    }
}
