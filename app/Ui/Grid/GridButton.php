<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;

/** Tlačítko nad tabulkou — nové zařízení, export, hromadný tisk. */
final class GridButton implements UiPayload
{
    private ?string $help = null;

    /** @var array<string, string> */
    private array $options = [];

    public function __construct(
        public readonly string $target,
        public readonly string $label,
    ) {}

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    /** @param array<string, string> $options */
    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'uri' => $this->target,
            'label' => $this->label,
            'options' => $this->options,
            'help' => $this->help,
        ];
    }
}
