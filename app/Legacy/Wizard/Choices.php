<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Decision;
use App\Legacy\Preflight\Finding;
use App\Legacy\Resolutions;
use App\Legacy\Schema\TargetColumn;

/**
 * Co průvodce k blokujícímu nálezu nabídne a jak to řekne správci. Nabízí
 * jen to, co převod umí (`Resolutions`) a co cílový sloupec snese —
 * vyprázdnit povinný sloupec nejde.
 */
final class Choices
{
    /** Nález zůstane otevřený; průvodce se na něj zeptá příště. */
    public const string LATER = 'later';

    private const array LABELS = [
        'delete-rows' => 'Smazat postižené řádky',
        'set-null' => 'Vyprázdnit hodnotu (NULL), řádky ponechat',
        'set-value' => 'Doplnit hodnotu, kterou zadám',
        'keep-lowest-id' => 'Nechat řádek s nejnižším id, ostatní duplicitní smazat',
        'round' => 'Zaokrouhlit na celé číslo',
        'truncate' => 'Zkrátit na délku, kterou cíl dovolí',
        'shift-forward' => 'Posunout o hodinu dopředu, tedy za změnu na letní čas',
        'recalculate' => 'Přepočítat zůstatek z převodů',
        'keep' => 'Ponechat uložený zůstatek',
        'swap-back' => 'Osy u těchto bodů neprohazovat — už jsou správně',
        'keep-record' => 'Záznam ponechat, soubor označit jako nedostupný',
        'take-disk' => 'Přenést soubor tak, jak je na disku (opraví velikost a součet v záznamu)',
    ];

    /** Kde obecný popis akce u konkrétního nálezu neříká, co se stane. */
    private const array LABELS_FOR = [
        'reference.orphan.set-null' => 'Vyprázdnit odkaz (NULL), řádky ponechat',
        'reference.cascade.set-null' => 'Vyprázdnit odkaz (NULL), řádky ponechat',
        'unique.duplicate.set-null' => 'Hodnotu nechat jen u nejnižšího id, ostatním vyprázdnit (NULL)',
        'gps.swapped.set-null' => 'Polohu u těchto bodů smazat',
    ];

    /** @return array<string, string> akce => popis, poslední je „rozhodnu později" */
    public static function for(Finding $finding, ?TargetColumn $column, bool $decided = false): array
    {
        $choices = [];

        foreach (Resolutions::actionsFor($finding->code) as $action) {
            if ($action !== 'set-null' || ! $column instanceof TargetColumn || $column->nullable) {
                $choices[$action] = self::label($finding->code, $action);
            }
        }

        return $choices + [self::LATER => $decided ? 'Nechat beze změny' : 'Rozhodnu později'];
    }

    public static function describe(Decision $decision): string
    {
        $label = self::label($decision->code, $decision->action);

        return $decision->value === null ? $label : "{$label}: „{$decision->value}“";
    }

    private static function label(string $code, string $action): string
    {
        return self::LABELS_FOR[$code.'.'.$action] ?? self::LABELS[$action] ?? $action;
    }
}
