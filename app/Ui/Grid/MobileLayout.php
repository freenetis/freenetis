<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;

/**
 * Které sloupce nesou záznam na telefonu, kde se řádek o deseti sloupcích
 * nevejde a frontend kreslí kartu.
 *
 * Čtyři sloty: `title` je sloupec, podle kterého se záznam pozná,
 * `identifier` číslo vedle něj, `badges` sloupce, které se čtou jako stav
 * nebo typ, a `meta` dva až tři řádky štítek/hodnota. Bez deklarace si
 * sloty odvodí frontend z metadat polí, takže je tohle čistě aditivní.
 *
 * Uživatelský výběr sloupců kartu **neovlivňuje** (rozhodnuto 2026-10-02):
 * jsou to dvě prezentace týchž dat a míchat je znamená, že si uživatel na
 * notebooku rozbije zobrazení na telefonu.
 */
final class MobileLayout implements UiPayload
{
    /** @var array<string, string|array{column: string, label?: string, callback?: string}> */
    private array $single = [];

    /** @var array<string, list<string|array{column: string, label?: string, callback?: string}>> */
    private array $lists = [];

    /** @param string|array{column: string, label?: string, callback?: string} $entry */
    public function title(string|array $entry): self
    {
        $this->single['title'] = $entry;

        return $this;
    }

    /** @param string|array{column: string, label?: string, callback?: string} $entry */
    public function identifier(string|array $entry): self
    {
        $this->single['identifier'] = $entry;

        return $this;
    }

    /** @param list<string|array{column: string, label?: string, callback?: string}> $entries */
    public function badges(array $entries): self
    {
        $this->lists['badges'] = $entries;

        return $this;
    }

    /** @param list<string|array{column: string, label?: string, callback?: string}> $entries */
    public function meta(array $entries): self
    {
        $this->lists['meta'] = $entries;

        return $this;
    }

    public function isEmpty(): bool
    {
        return $this->single === [] && $this->lists === [];
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        $slots = [];

        foreach ($this->single as $slot => $entry) {
            $slots[$slot] = $this->entry($entry);
        }

        foreach ($this->lists as $slot => $entries) {
            $slots[$slot] = array_map($this->entry(...), $entries);
        }

        return $slots;
    }

    /**
     * @param  string|array{column: string, label?: string, callback?: string}  $entry
     * @return array{column: string, label?: string, callback?: string}
     */
    private function entry(string|array $entry): array
    {
        if (is_string($entry)) {
            return ['column' => $entry];
        }

        $normalized = ['column' => $entry['column']];

        foreach (['label', 'callback'] as $key) {
            if (isset($entry[$key])) {
                $normalized[$key] = $entry[$key];
            }
        }

        return $normalized;
    }
}
