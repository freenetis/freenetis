<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;

/**
 * Jedna akce nad záznamem — odkaz, který grid doplní o hodnotu ze řádku.
 */
final class RowAction implements UiPayload
{
    private ?string $icon = null;

    private ?string $confirm = null;

    private string $method = 'get';

    /** @var (callable(array<string, mixed>): bool)|null */
    private $condition = null;

    /**
     * @param  string  $name  sloupec, jehož hodnota se připojí na konec cíle
     * @param  string  $target  relativní, jazykově neutrální cesta
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $target,
    ) {}

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** Akci, která se nedá vzít zpět, předchází otázka. */
    public function confirm(string $question): self
    {
        $this->confirm = $question;

        return $this;
    }

    /** Akce, která zapisuje, nesmí být odkaz — prohlížeč ji přednačítá. */
    public function post(): self
    {
        $this->method = 'post';

        return $this;
    }

    /**
     * Akce, která se nabídne jen u řádku, kde má smysl.
     *
     * Stará verze to umí jako `add_conditional_action()->condition(…)`
     * s funkcí z `helpers/condition.php`: smazat jde jen člen, který je
     * dost dlouho bývalý, schválit jen žadatel, který podal přihlášku.
     * Oprávnění tím nejsou — to rozhoduje, jestli se akce deklaruje
     * vůbec; tohle rozhoduje řádek.
     *
     * @param  callable(array<string, mixed>): bool  $condition
     */
    public function when(callable $condition): self
    {
        $this->condition = $condition;

        return $this;
    }

    /** @param array<string, mixed> $row */
    public function appliesTo(array $row): bool
    {
        return $this->condition === null || ($this->condition)($row);
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'url' => $this->target,
            'action' => 'action',
            'img' => $this->icon,
            'method' => $this->method,
            'confirm' => $this->confirm,
            'script' => null,
            'nextval' => null,
        ];
    }

    /** Cíl akce pro konkrétní řádek. */
    public function targetFor(mixed $value): string
    {
        return rtrim($this->target, '/').'/'.(is_scalar($value) ? (string) $value : '');
    }
}
