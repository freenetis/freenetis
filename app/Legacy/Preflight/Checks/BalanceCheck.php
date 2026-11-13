<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * `accounts.balance` je cache, kterou stará verze přepočítává v PHP (N2) —
 * a mohla se rozejít se součtem převodů. Dnes je čistá, ale preflight se
 * pouští těsně před převodem, ne jednou.
 *
 * Rozejitý zůstatek zastaví: převod ho nemá tiše přenést a kontrola na
 * haléř (F2b.5) by pak selhala. Rozhodne `resolutions` — přepočítat, nebo
 * nechat. Jednostranné převody (jedna strana NULL) jsou konstrukce, ne
 * chyba; jen se vypíšou, protože o ně se liší globální součet.
 */
final class BalanceCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        if (array_diff(['accounts', 'transfers'], $map->convertedTables()) !== []) {
            return;
        }

        // Měří se stav **po převodu**: ten zaokrouhluje zůstatek i každý
        // převod zvlášť na haléře (`ValueConverter`), takže rozdíl může
        // vzniknout až jím — dva převody po 55,295999 dají 110,60, zůstatek
        // 110,591998 se zaokrouhlí na 110,59. Nezaokrouhlená čísla by
        // odpověděla na jinou otázku, než o kterou u převodu jde.
        // Zaokrouhluje se přetypováním, ne `ROUND`: import zaokrouhluje
        // v PHP (půlku nahoru), zatímco `ROUND` v MySQL k sudé číslici —
        // a kontrola po převodu (F2b.5) měří touž otázku, takže se obě
        // musí ptát stejně.
        $sums = 'SELECT account, SUM(delta) AS total FROM ('
            .'SELECT destination_id AS account, CAST(amount AS DECIMAL(20,2)) AS delta FROM transfers WHERE destination_id IS NOT NULL '
            .'UNION ALL SELECT origin_id, -CAST(amount AS DECIMAL(20,2)) FROM transfers WHERE origin_id IS NOT NULL'
            .') moves GROUP BY account';
        $drift = 'ABS(CAST(COALESCE(a.balance, 0) AS DECIMAL(20,2)) - COALESCE(s.total, 0)) >= 0.005';
        $from = "accounts a LEFT JOIN ({$sums}) s ON s.account = a.id WHERE {$drift}";

        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM {$from}");

        if ($count > 0) {
            yield new Finding('money.balance_drift', Severity::Blocker, 'Zůstatek účtu nesouhlasí se součtem jeho převodů (N2).', 'accounts', 'balance', $count, Sample::column($map->legacy->connection()->select("SELECT a.id AS v FROM {$from} ORDER BY a.id LIMIT ".Sample::SIZE)));
        }

        $where = 'origin_id IS NULL OR destination_id IS NULL';
        $oneSided = Sample::count($map, "SELECT COUNT(*) AS n FROM transfers WHERE {$where}");

        if ($oneSided > 0) {
            yield new Finding('money.one_sided', Severity::Info, 'Převod s jednou stranou NULL — o ně se liší globální součet zůstatků; kontrola po převodu s nimi počítá.', 'transfers', null, $oneSided, Sample::ids($map, 'transfers', $where));
        }
    }
}
