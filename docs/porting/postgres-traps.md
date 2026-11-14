# Pasti Postgresu při portu dotazů (F3.3)

Referenční soubor pro playbook fáze 4. Není to úvod do Postgresu — je to
seznam míst, kde se **dotaz staré verze přepíše, nebo přestane dělat totéž**,
s čísly, kolik toho v repozitáři staré verze je.

Čísla jsou měřená 2026-11-14 nad `application/` (bez `application/vendors/`)
a započítaná jen tam, kde vzor stojí v SQL, ne v PHP. Sloupec **zůstává**
odečítá soubory, které zanikají s rozhodnutím o rozsahu (kapitola 8):
`members_traffic`, `phone_*`, `ulog*`, `device_autobackup`, `eon`, `vtiger`,
`stats`, `network_map`, správa ACL a mobilní aplikace.

## Co se musí přepsat, a kolikrát

| vzor staré verze | v Postgresu | celkem | zůstává | příklad |
| --- | --- | --- | --- | --- |
| `IF(a, b, c)` | `CASE WHEN a THEN b ELSE c END` | 251 | **250** | `models/street.php:117` |
| `IFNULL(a, b)` | `COALESCE(a, b)` | 291 | **179** | `models/approval_template.php:106` |
| `INET_ATON(x)` | nic — adresa je `inet` a porovnává se přímo | 125 | **118** | `models/link.php:421` |
| `CURDATE()` | `CURRENT_DATE` | 85 | **81** | `models/users_contacts.php:63` |
| `GROUP_CONCAT(x)` | `string_agg(x, ', ' ORDER BY …)` | 79 | **74** | `models/connection_request.php:211` |
| `COLLATE utf8_*` | kolace `cs-CZ-x-icu`, nebo `citext` | 24 | **24** | `models/search.php:322` |
| `LIMIT a, b` | `LIMIT b OFFSET a` | 14 | **14** | `models/material.php:143` |
| `SUBSTRING_INDEX(s, d, n)` | `split_part(s, d, n)` | 12 | **12** | `models/key.php:192` |
| `INTERVAL n UNIT` | `INTERVAL 'n unit'` (v apostrofech) | 10 | **6** | `models/monitor_host.php:376` |
| `DATE_ADD` / `DATE_SUB` | `+ INTERVAL '…'` / `- INTERVAL '…'` | 7 | **4** | `models/log.php:111` |
| `UNIX_TIMESTAMP(t)` | `EXTRACT(EPOCH FROM t)` | 5 | **3** | `models/email_queue.php:482` |
| `INET_NTOA(n)` | nic — viz `INET_ATON` | 4 | **4** | `models/subnet.php:627` |
| `DATEDIFF(a, b)` | `a::date - b::date` (dává `integer`) | 4 | **4** | `models/member.php:1007` |
| `MONTH(t)` / `YEAR(t)` | `EXTRACT(MONTH FROM t)` | 27 | **1** | `helpers/date.php:555` |
| `DATE_FORMAT(t, f)` | `to_char(t, f)` — **jiný jazyk formátu** | 3 | **1** | `models/log.php:111` |
| `FIND_IN_SET(x, s)` | `x = ANY(string_to_array(s, ','))` | 2 | **2** | `models/email_queue.php:300` |
| `RAND()` | `random()` | 4 | 0 | — |
| `ON DUPLICATE KEY UPDATE` | `ON CONFLICT (…) DO UPDATE SET` | 4 | 0 | — |
| `STR_TO_DATE(s, f)` | `to_date(s, f)` | 2 | 0 | — |

`IF()` je nejdražší položka celého portu dotazů a plán ji nejmenoval: dvě
stě padesát míst, z toho patnáct uvnitř `CONCAT()` nebo `ORDER BY`, kde se
`CASE` rozepíše nejhůř.
`INET_ATON` je naopak nejlepší zpráva — sto osmnáct míst **zmizí**, protože
adresa je v novém schématu `inet` a dá se porovnat a řadit sama.

## Co se nedá spočítat

**Přísnější `GROUP BY`.** MySQL (bez `ONLY_FULL_GROUP_BY`) nechá v `SELECT`
sloupec, který není ani ve `GROUP BY`, ani v agregaci, a vrátí z něj
libovolný řádek skupiny. Postgres to odmítne. V repozitáři je **213**
`GROUP BY`, a který z nich to potká, se pozná až za běhu. Buď se sloupec
přidá do `GROUP BY`, nebo se obalí (`MIN`, `max`), nebo — a to je nejčastěji
správné — se seskupí podle primárního klíče tabulky, protože Postgres pak
ostatní sloupce té tabulky dovolí (`GROUP BY vlans.id`, viz
`App\Domain\Network\Queries\VlansOverview`).

**`LIKE` je citlivé na velikost písmen.** Pod `utf8_czech_ci` nebylo; v
Postgresu je. Hledání proto jde přes `ILIKE`
(`App\Ui\Grid\Query\FilterApplier:61`) a čtyři sloupce, kde se rovnost má
chovat bez ohledu na velikost, jsou `citext`: `users.login`,
`api_accounts.username`, `contacts.value`, `keys.name`.

**Řazení.** Bez kolace řadí Postgres podle bajtů a `Čapek` skončí za `Žák`.
Třináct sloupců se jmény má proto kolaci `cs-CZ-x-icu` (seznam je
`SORTED_AS_NAMES` v `docs/schema-baseline/rules.py`). U dotazu, který řadí
podle výrazu, se kolace nedědí — musí se napsat (`ORDER BY x COLLATE
"cs-CZ-x-icu"`).

**Dělení celých čísel.** MySQL `5/2` je 2.5, Postgres 2. Kde se v SQL dělí
počty (procenta, průměry), musí jít aspoň jeden operand na `numeric`.

**Příznak není číslo.** 52 sloupců je v novém schématu `boolean`, takže
`SUM(flag)` Postgres odmítne; je to `COUNT(*) FILTER (WHERE flag)` nebo
`SUM(CASE WHEN flag THEN 1 ELSE 0 END)`. A naopak: čtyři sloupce, které
vypadaly jako příznak, výčet jsou (F3.2), takže se porovnávají s číslem,
ne s `true`.

**Prázdný řetězec není NULL.** V MySQL se do `NOT NULL` sloupce zapsalo `''`
a aplikace to čte jako „nevyplněno"; v Postgresu je `'' <> NULL` a
`COALESCE(x, 'y')` prázdný řetězec nechá být. Kde dotaz testoval
`x IS NULL`, musí testovat obojí (`nullif(x, '') IS NULL`).

**Velikost písmen v identifikátorech.** Nezakázkovaný identifikátor Postgres
převede na malá písmena, MySQL ho nechá. Pět sloupců baseline velká písmena
má: `bank_accounts.IBAN`, `bank_accounts.SWIFT`, `devices.PPPoE_logging_in`,
`login_logs.IP_address`, `subnets.OSPF_area_id`. V syrovém SQL se musí psát
v dvojitých uvozovkách, jinak dotaz spadne na „column does not exist".
Eloquent je uvozuje sám.

**Zpětné apostrofy.** Identifikátor se v Postgresu uvozuje `"takto"`. Vzor
`` `tabulka` `` v novém dotazu je skoro vždy přenesený řádek staré verze.

## Co se naopak bát nemusí

`CONCAT`, `COALESCE`, `GREATEST`, `LEAST`, `NOW()`, `SUBSTRING`, `REPLACE`,
`TRIM`, `UPPER`, `LOWER` i `CAST` fungují v obou. `||` je v Postgresu
spojení textu a v MySQL logické „nebo" — v repozitáři staré verze ale
v žádném dotazu není, takže se nemá odkud přenést.

## Hlídá to kontrola, ne revize

`tools/check-conventions.php` prochází řetězce v `app/` a vzory z první
tabulky **shodí build**. Nehledá v komentářích (jde přes AST, ne grepem),
takže `` `IFNULL` `` v dokumentačním bloku projde — a tenhle soubor taky.

Výjimka je `app/Legacy/`: ta vrstva se ptá staré databáze MySQL, takže
`COLLATE utf8_bin` nebo `` `tabulka` `` tam nejsou chyba, ale správná
syntaxe pro spojení, se kterým mluví.
