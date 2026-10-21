<?php

declare(strict_types=1);

namespace App\Ui\Grid\Rows;

use App\Ui\Callbacks\CallbackName;
use RuntimeException;

/**
 * Buňky, které musí vykreslit server.
 *
 * Třináct callbacků ze staré verze se nedá popsat řádkem a jménem:
 * potřebují dotaz navíc, relaci nebo vlastní formulářový prvek
 * (`docs/contract/callbacks.md`). Odpověď je nese vykreslené a pole má
 * `applied_callback: true`.
 *
 * Vykreslení přidává port té domény, ne kontraktová vrstva — ta jen ví,
 * kam ho zapsat. Sloupec, který takový callback pojmenuje bez
 * zaregistrovaného vykreslení, proto skončí výjimkou: tiché vrácení
 * syrové hodnoty by vypadalo jako hotová stránka.
 */
final class BackendCallbacks
{
    /** @var array<string, callable(mixed, array<string, mixed>, list<mixed>): mixed> */
    private array $renderers = [];

    /** @param callable(mixed, array<string, mixed>, list<mixed>): mixed $renderer */
    public function register(CallbackName $name, callable $renderer): void
    {
        $this->renderers[$name->value] = $renderer;
    }

    public function has(CallbackName $name): bool
    {
        return isset($this->renderers[$name->value]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<mixed>  $arguments
     */
    public function render(CallbackName $name, mixed $value, array $row, array $arguments): mixed
    {
        if (! isset($this->renderers[$name->value])) {
            throw new RuntimeException(
                "Callback `{$name->value}` vykresluje server, ale vykreslení není zaregistrované."
            );
        }

        return ($this->renderers[$name->value])($value, $row, $arguments);
    }
}
