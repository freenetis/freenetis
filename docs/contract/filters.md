# Filtr gridu (F2.6)

**Generovaný soubor — needitovat ručně.** Vzniká příkazem:

```bash
python3 docs/contract/build.py
```

Nový model filtru je plochý seznam podmínek `{field, op, value}` s `match: all|any` (kapitola 5.2.4). Tentýž objekt chodí v URL (`g[<id>][filter]`), v uloženém pohledu i v exportu.

Stará verze místo toho posílala **čtyři souběžná pole** (`on`, `types`, `opers`, `values`), kde operátor byl číslo. Převodní tabulka níž je proto zároveň zadáním pro `filter_queries` → `grid_views` (F2b.4).

## Operátory

| operátor | co dělá | hodnot | kód staré verze | typy |
| --- | --- | :---: | :---: | --- |
| `eq` | rovná se | 1 | 3, 5 | `boolean`, `combo`, `date`, `network_address`, `number`, `select`, `select_number`, `text` |
| `neq` | nerovná se | 1 | 4, 6 | `combo`, `date`, `network_address`, `number`, `select`, `select_number`, `text` |
| `lt` | menší než | 1 | 7 | `date`, `number`, `select_number` |
| `lte` | menší nebo rovno | 1 | 8 | `date`, `number`, `select_number` |
| `gt` | větší než | 1 | 9 | `date`, `number`, `select_number` |
| `gte` | větší nebo rovno | 1 | 10 | `date`, `number`, `select_number` |
| `contains` | obsahuje podřetězec | 1 | 1 | `combo`, `network_address`, `text` |
| `not_contains` | neobsahuje podřetězec | 1 | 2 | `combo`, `network_address`, `text` |
| `starts_with` | začíná na | 1 | — | `text` |
| `ends_with` | končí na | 1 | — | `text` |
| `in` | je jedna z hodnot | n | — | `combo`, `number`, `select`, `select_number` |
| `not_in` | není žádná z hodnot | n | — | `combo`, `number`, `select`, `select_number` |
| `between` | v rozsahu včetně krajů | 2 | — | `date`, `number` |
| `is_null` | prázdné | 0 | 15 | `date`, `network_address`, `number`, `select`, `text`, `value_list` |
| `not_null` | neprázdné | 0 | 16 | `date`, `network_address`, `number`, `select`, `text`, `value_list` |
| `bit_set` | bit je nastavený | 1 | 11 | `bit` |
| `bit_clear` | bit není nastavený | 1 | 12 | `bit` |
| `in_subnet` | adresa patří do podsítě | 1 | 13 | `network_address` |
| `not_in_subnet` | adresa nepatří do podsítě | 1 | 14 | `network_address` |
| `has_any` | seznam v buňce obsahuje hodnotu | 1 | — | `value_list` |

**Dvakrát `eq`** není nedopatření. Stará verze rozlišovala `LIKE '{v}'` (bez ohledu na velikost písmen, kód 3) a `= '{v}'` (kód 5), protože v MySQL o tom rozhodoval operátor. V Postgresu o tom rozhoduje typ sloupce — `citext` na identitě (kapitola 5.8) —, takže operátor zůstává jeden a obě čísla se převedou na `eq`.

## Co smí který typ sloupce

Uložený pohled se při načtení ověřuje proti téhle tabulce: neznámé pole nebo operátor, který typ nedovoluje, pohled **nezahodí potichu** — načte se jako neúplný.

| typ | operátory |
| --- | --- |
| `bit` | `bit_set`, `bit_clear` |
| `boolean` | `eq` |
| `combo` | `eq`, `neq`, `contains`, `not_contains`, `in`, `not_in` |
| `date` | `eq`, `neq`, `lt`, `lte`, `gt`, `gte`, `between`, `is_null`, `not_null` |
| `network_address` | `eq`, `neq`, `contains`, `not_contains`, `in_subnet`, `not_in_subnet`, `is_null`, `not_null` |
| `number` | `eq`, `neq`, `lt`, `lte`, `gt`, `gte`, `between`, `in`, `not_in`, `is_null`, `not_null` |
| `select` | `eq`, `neq`, `in`, `not_in`, `is_null`, `not_null` |
| `select_number` | `eq`, `neq`, `lt`, `lte`, `gt`, `gte`, `in`, `not_in` |
| `text` | `contains`, `not_contains`, `eq`, `neq`, `starts_with`, `ends_with`, `is_null`, `not_null` |
| `value_list` | `has_any`, `is_null`, `not_null` |

## Co je proti staré verzi nové

| typ | operátor | proč |
| --- | --- | --- |
| `boolean` | `eq` | typ v číselníku staré verze nebyl, `bit` ho zastupoval |
| `combo` | `in` | výčet voleb bez opakování podmínky |
| `combo` | `not_in` | protějšek k `in` |
| `date` | `between` | totéž pro období |
| `number` | `between` | rozsah se dnes skládá ze dvou podmínek, uložený pohled ho má mít jako jednu |
| `number` | `in` | výčet ID bez opakování podmínky |
| `number` | `is_null` | číslo bez hodnoty je legitimní dotaz |
| `number` | `not_in` | protějšek k `in` |
| `number` | `not_null` | protějšek k `is_null` |
| `select` | `in` | výčet voleb bez opakování podmínky |
| `select` | `is_null` | volba bez hodnoty je legitimní dotaz |
| `select` | `not_in` | protějšek k `in` |
| `select` | `not_null` | protějšek k `is_null` |
| `select_number` | `in` | výčet voleb bez opakování podmínky |
| `select_number` | `not_in` | protějšek k `in` |
| `text` | `ends_with` | protějšek k `starts_with` |
| `text` | `starts_with` | `pg_trgm` index zvládne předponu levněji než `contains` |
| `value_list` | `has_any` | seznam v buňce se jinak než obsažením filtrovat nedá |
| `value_list` | `is_null` | buňka bez jediné hodnoty je legitimní dotaz; `array_agg` pod levým spojením vrací `NULL`, ne prázdné pole |
| `value_list` | `not_null` | protějšek k `is_null` |

Nový typ sloupce: `boolean` — stará verze ho filtrovala jako `select` s volbami ano/ne, `value_list` — buňka s víc hodnotami; podřetězec v slitém textu není filtr.
