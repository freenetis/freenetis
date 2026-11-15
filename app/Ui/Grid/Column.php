<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Callbacks\CallbackName;
use App\Ui\Envelope\UiPayload;

/**
 * Jeden deklarovaný sloupec gridu.
 *
 * Deklarace je zároveň jediná cesta, kterou se hodnota dostane do
 * odpovědi: datasource se skládá výhradně z toho, co je tady. Stará verze
 * serializovala celý řádek ORM, a proto `users/show_all` dodnes posílá
 * heslo (kapitola 5.2).
 */
class Column implements UiPayload
{
    private string $label;

    private bool $orderable = false;

    private ?string $sortColumn = null;

    private ?string $url = null;

    private ?string $dataName = null;

    private ?string $modal = null;

    /** @var list<string> */
    private array $modalArgs = [];

    private ?CallbackName $callback = null;

    /** @var list<mixed> */
    private array $callbackArgs = [];

    private ?string $help = null;

    private ?string $class = null;

    private ?string $style = null;

    private ColumnType $type = ColumnType::Text;

    private bool $visible = true;

    private bool $filterable = false;

    private bool $searchable = false;

    private ?Summary $summary = null;

    /** @var list<string> */
    private array $reads = [];

    public function __construct(public readonly string $name, ?string $label = null)
    {
        $this->label = $label ?? $name;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function orderable(bool $orderable = true): static
    {
        $this->orderable = $orderable;

        return $this;
    }

    /**
     * Sloupec, podle kterého se řadí, když se jmenuje jinak než tenhle.
     *
     * Stará verze to umí druhým argumentem (`order_callback_field('type',
     * 'type_name')`): v buňce je typ člena, ale abecedně se řadí podle jeho
     * jména, ne podle čísla v `enum_types`. Bez toho by „řadit podle typu"
     * míchalo členy v pořadí, které na obrazovce není vidět.
     */
    public function sortBy(string $column): static
    {
        $this->sortColumn = $column;
        $this->orderable = true;

        return $this;
    }

    /** Jméno, které půjde do `ORDER BY`. */
    public function sortColumn(): string
    {
        return $this->sortColumn ?? $this->name;
    }

    public function callback(CallbackName $callback, mixed ...$args): static
    {
        $this->callback = $callback;
        $this->callbackArgs = array_values($args);

        return $this;
    }

    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    public function css(?string $class = null, ?string $style = null): static
    {
        $this->class = $class;
        $this->style = $style;

        return $this;
    }

    public function type(ColumnType $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Buňka jako odkaz — hodnota sloupce je ID, popisek je v jiném poli.
     *
     * Stará verze to umí jako `order_link_field('sequence_id')
     * ->link('sequences/show', 'sequence_name')` a frontend to čte podle
     * `url` a `data_name` (`grid/callbackCaller.tsx`): bez nich by
     * v buňce bylo číslo číselné řady místo jejího jména.
     */
    public function link(string $target, ?string $label = null): static
    {
        $this->url = $target;
        $this->dataName = $label;

        if ($label !== null) {
            $this->reads[] = $label;
        }

        return $this;
    }

    /**
     * Buňka, která otevře okno nad stránkou — stav tiketu se mění tam.
     *
     * Stará verze to umí jako `->modal(cíl, sloupec, titulek)`; frontend
     * čte `modal` a `args.modal` (`grid/columns.ts`) a hodnotu toho
     * sloupce připojí na konec cíle.
     */
    public function modal(string $target, string $field, string $title): static
    {
        $this->modal = $target;
        $this->modalArgs = [$field, $title];

        return $this;
    }

    /** Sloupec, který se při prvním zobrazení neukáže; uživatel si ho zapne. */
    public function hiddenByDefault(): static
    {
        $this->visible = false;

        return $this;
    }

    public function filterable(bool $filterable = true): static
    {
        $this->filterable = $filterable;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function summary(Summary $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    /**
     * Další pole záznamu, která potřebuje callback ve frontendu.
     *
     * Přidává, nenahrazuje: `link()` si sem připisuje pole s popiskem
     * a po `->link(…)->reads(…)` by o ně jinak přišel.
     *
     * Do řádku jde jen to, co je deklarované (5.2). Callback ale někdy čte
     * sousední pole — `devices_field` počet zařízení i jejich jména do
     * tooltipu. Stará verze je posílala, protože posílala celý řádek; nová
     * je pošle, jen když o ně sloupec výslovně řekne.
     */
    public function reads(string ...$fields): static
    {
        $this->reads = array_values(array_unique([...$this->reads, ...$fields]));

        return $this;
    }

    /** @return list<string> */
    public function readFields(): array
    {
        return $this->reads;
    }

    public function isOrderable(): bool
    {
        return $this->orderable;
    }

    public function isFilterable(): bool
    {
        return $this->filterable;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function columnType(): ColumnType
    {
        return $this->type;
    }

    public function summaryKind(): ?Summary
    {
        return $this->summary;
    }

    public function backendCallback(): ?CallbackName
    {
        return $this->callback?->rendersOnBackend() === true ? $this->callback : null;
    }

    /** @return list<mixed> */
    public function callbackArguments(): array
    {
        return $this->callbackArgs;
    }

    /**
     * Argumenty, které si frontend vyzvedne pod jménem toho, komu patří.
     *
     * `null` zůstává, když není ani jeden: stará verze tam `null` posílá
     * a kontrakt je zmrazený.
     *
     * @return array<string, list<mixed>>|null
     */
    private function arguments(): ?array
    {
        $arguments = [];

        if ($this->callbackArgs !== []) {
            $arguments['callback'] = $this->callbackArgs;
        }

        if ($this->modalArgs !== []) {
            $arguments['modal'] = $this->modalArgs;
        }

        return $arguments === [] ? null : $arguments;
    }

    /**
     * Pole tak, jak ho čte frontend.
     *
     * Klíče jsou převzaté ze staré verze včetně těch, které nová verze
     * nepoužívá (`bool`, `direction_label`) — frontend je čte a kontrakt
     * je zmrazený. `callback` jde holým jménem; prefix `callback::`
     * frontend stejně zahazuje.
     *
     * @return array<string, mixed>
     */
    public function toUiArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'order' => $this->orderable,
            'callback' => $this->callback?->value,
            'applied_callback' => $this->callback?->rendersOnBackend() ?? false,
            'args' => $this->arguments(),
            'modal' => $this->modal,
            'help' => $this->help,
            'class' => $this->class,
            'style' => $this->style,
            'bool' => null,
            'direction' => null,
            'direction_label' => null,
            'return_link' => null,
            'url' => $this->url,
            'data_name' => $this->dataName,
            'type' => $this->type->value,
            'visible' => $this->visible,
            'summary' => $this->summary?->value,
        ];
    }
}
