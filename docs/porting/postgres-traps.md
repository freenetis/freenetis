# Pasti Postgresu při portu dotazů (F3.3)

Referenční soubor pro playbook fáze 4. Není to úvod do Postgresu — je to
seznam míst, kde se **dotaz staré verze přepíše, nebo přestane dělat totéž**,
s čísly, kolik toho v repozitáři staré verze je.

## Co se musí přepsat, a kolikrát

Tabulku **generuje** `php tools/count-mysql-sql.php --write`, a to **týmiž
pravidly**, jakými kontrola konvencí hlídá nový kód
(`tools/mysql-sql-rules.php`). Měří se výskyt v napsaném řetězci, ne na
řádku a ne v komentáři: dotaz slepený konkatenací se bere jako jeden
řetězec, takže `"LIMIT ".$a.", ".$b` se počítá jednou. Sloupec **zůstává**
odečítá soubory, jejichž funkce zaniká rozhodnutím o rozsahu (kapitola 8) —
seznam je v tom skriptu, u každé položky s odkazem na kapitolu. Poslední
sloupec je řádek, na kterém **začíná dotaz** s prvním takovým výskytem;
samotný vzor může být o pár řádků dál v tomtéž řetězci.

<!-- tabulka: php tools/count-mysql-sql.php --write -->
| vzor staré verze | v Postgresu | celkem | zůstává | dotaz od řádku |
| --- | --- | --- | --- | --- |
| `IF(a, b, c)` | CASE WHEN a THEN b ELSE c END | 270 | **264** | `application/models/street.php:114` |
| `IFNULL()` | COALESCE() | 290 | **176** | `application/models/approval_template.php:98` |
| `zpětný apostrof` | dvojité uvozovky | 306 | **164** | `application/models/filter_query.php:77` |
| `INET_ATON()/INET_NTOA()` | typ `inet` sám, nebo `masklen()`, `network()`, `broadcast()` | 130 | **111** | `application/libraries/Filter_form.php:228` |
| `CURDATE()` | CURRENT_DATE | 87 | **83** | `application/models/users_contacts.php:59` |
| `GROUP_CONCAT()` | string_agg(x::text, ',' ORDER BY …) | 74 | **69** | `application/models/connection_request.php:193` |
| `LIMIT a, b` | LIMIT b OFFSET a | 68 | **65** | `application/models/approval_template.php:56` |
| `COLLATE utf8_*` | typ `citext` nebo `ILIKE`; kolace `cs-CZ-x-icu` řadí, ale na velikost písmen se dívá | 29 | **29** | `application/libraries/Filter_form.php:167` |
| `SUBSTRING_INDEX()` | `split_part()` jen pro n = 1, jinak `(array_agg(x ORDER BY y))[1]` | 12 | **12** | `application/models/key.php:169` |
| `DATEDIFF()` | rozdíl dat (`a::date - b::date`) | 6 | **6** | `application/models/member.php:1003` |
| `INTERVAL n UNIT` | INTERVAL 'n unit', u vázané hodnoty `? * INTERVAL '1 minute'` | 9 | **5** | `application/models/monitor_host.php:327` |
| `proměnná @x :=` | rekurzivní CTE (`WITH RECURSIVE`) | 5 | **5** | `application/models/file_category.php:576` |
| `DATE_ADD()/DATE_SUB()` | ± INTERVAL '…', u vázané hodnoty `? * INTERVAL '1 day'` | 7 | **4** | `application/models/log.php:104` |
| `UNIX_TIMESTAMP()` | EXTRACT(EPOCH FROM …) | 5 | **3** | `application/models/email_queue.php:478` |
| `FIND_IN_SET()` | x = ANY(string_to_array(s, ',')) | 2 | **2** | `application/models/email_queue.php:295` |
| `DATE_FORMAT()` | to_char() — jiný jazyk formátu | 3 | **1** | `application/models/log.php:104` |
| `FROM_UNIXTIME()` | to_timestamp() | 1 | **1** | `application/models/email_queue.php:478` |
| `AUTO_INCREMENT` | identita sloupce, hodnotu vrací RETURNING | 1 | **1** | `application/models/log.php:60` |
| `MONTH()/YEAR()` | EXTRACT(MONTH FROM …), která vrací `numeric` | 12 | **0** | — |
| `ON DUPLICATE KEY UPDATE` | ON CONFLICT (…) DO UPDATE | 4 | **0** | — |
| `RAND()` | random() | 4 | **0** | — |
| `STR_TO_DATE()` | to_date() | 2 | **0** | — |
| `LAST_INSERT_ID()` | RETURNING id | 1 | **0** | — |

Měřeno nad 649 soubory `application/` (bez `vendors/`), 2 se nepodařilo přečíst (`application/libraries/vtwsclib/third-party/Zend/Json/Decoder.php`, `application/views/keys/show_keybox.php`).
<!-- /tabulka -->

`IF(a, b, c)` je nejdražší položka celého portu dotazů a plán ji nejmenoval.
`INET_ATON()` je naopak nejlepší zpráva: adresa je v novém schématu `inet`,
takže se porovná a seřadí sama a většina těch míst **zmizí**. Pozor ale na
ta, kde stará verze s číslem počítá — `INET_ATON(s.network_address) +
~INET_ATON(s.netmask)` nebo `32 - log2(…)` pro délku prefixu
(`models/subnet.php`, `controllers/json.php`). Tam se to nemaže, ale
přepisuje na `network()`, `broadcast()`, `masklen()` a `<<=`.

## Co se nedá spočítat

**Přísnější `GROUP BY`.** MySQL (bez `ONLY_FULL_GROUP_BY`) nechá v `SELECT`
sloupec, který není ani ve `GROUP BY`, ani v agregaci, a vrátí z něj
libovolný řádek skupiny. Postgres to odmítne. V repozitáři je **213**
`GROUP BY`, a který z nich to potká, se pozná až za běhu. Buď se sloupec
přidá do `GROUP BY`, nebo se obalí (`MIN`, `max`), nebo — a to je nejčastěji
správné — se seskupí podle primárního klíče tabulky, protože Postgres pak
ostatní sloupce té tabulky dovolí (`GROUP BY vlans.id`, viz
`App\Domain\Network\Queries\VlansOverview`).

**`CONCAT()` s NULL.** MySQL vrátí z `CONCAT('a', NULL)` **NULL**, Postgres
`'a'`. Je to nejčastější funkce ve staré verzi (366 výskytů) a skoro vždy
nad jmény z `LEFT JOIN`u — `CONCAT(u.name, ' ', u.surname)` —, tedy přesně
tam, kde NULL přichází. Nespadne to: starý dotaz vrátil NULL a stránka
nevypsala nic, nový vrátí `" "`. Kde se na to NULL ptá `IS NULL` nebo
`COALESCE`, musí se to přepsat (`concat_ws` chová se jinak taky:
NULL přeskočí).

**`LIKE` je citlivé na velikost písmen.** Pod `utf8_czech_ci` nebylo; v
Postgresu je. Hledání proto jde přes `ILIKE`
(`App\Ui\Grid\Query\FilterApplier:61`) a čtyři sloupce, kde se rovnost má
chovat bez ohledu na velikost, jsou `citext`: `users.login`,
`api_accounts.username`, `contacts.value`, `keys.name`. **Kolace
`cs-CZ-x-icu` tohle neřeší** — je deterministická, takže
`'Čapek' LIKE 'čapek%' COLLATE "cs-CZ-x-icu"` je nepravda. Kolace je na
řazení, `citext` a `ILIKE` na hledání.

**Řazení.** Bez kolace řadí Postgres podle bajtů a `Čapek` skončí za `Žák`.
Třináct sloupců se jmény má proto kolaci `cs-CZ-x-icu` (seznam je
`SORTED_AS_NAMES` v `docs/schema-baseline/rules.py`). U dotazu, který řadí
podle výrazu, se kolace nedědí — musí se napsat (`ORDER BY x COLLATE
"cs-CZ-x-icu"`).

**`string_agg` není `GROUP_CONCAT`.** Výchozí oddělovač MySQL je `,` bez
mezery, takže `string_agg(x, ', ')` mění výstup. A `string_agg` bere jen
text: `GROUP_CONCAT(kb.user_id)` nad číslem je `string_agg(kb.user_id::text,
',')`. Pořadí MySQL neslibovalo, `string_agg` ho chce napsané —
`ORDER BY` uvnitř agregace.

**`SUBSTRING_INDEX` není `split_part`.** MySQL vrátí všechno **před** n-tým
oddělovačem, `split_part` jen n-té pole: ze `'a.b.c'` je to `a.b` proti `b`.
Všech dvanáct míst staré verze je ale idiom „první řádek podle řazení"
(`SUBSTRING_INDEX(GROUP_CONCAT(x ORDER BY y), ',', 1)`), a ten se v Postgresu
píše `(array_agg(x ORDER BY y))[1]` nebo `DISTINCT ON` — čímž mimochodem
zmizí i stará chyba, kdy hodnota s čárkou (`IFNULL(kb.note,'')`) výsledek
uřízla.

**`INTERVAL` s vázanou hodnotou.** `INTERVAL 'n unit'` je literál, do
kterého se parametr dosadit nedá. Stará verze interpoluje
(`NOW() + INTERVAL ".intval($i)." MINUTE`); nový backend váže, takže je to
`? * INTERVAL '1 minute'` nebo `make_interval(mins => ?)`.

**Proměnné sezení.** `@pv := …` v MySQL drží stav mezi řádky; Postgres nic
takového nemá a dotaz se přepisuje na `WITH RECURSIVE`. Je to pět míst
(`models/email_queue.php`, `models/file_category.php`), ale jsou to ta
nejtěžší — rekurzivní průchod kategorií souborů a výběr navazujících
e-mailů. Všimni si, že `FIND_IN_SET` v `email_queue.php` je **vnitřek**
jednoho z nich: ten dotaz se nepřepíše po funkcích, zahodí se celý.

**Dělení celých čísel.** MySQL `5/2` je 2.5, Postgres 2. Kde se v SQL dělí
počty (procenta, průměry), musí jít aspoň jeden operand na `numeric`.

**Příznak není číslo.** 52 převedených sloupců je v novém schématu
`boolean`, takže `SUM(flag)` Postgres odmítne; je to
`COUNT(*) FILTER (WHERE flag)` nebo `SUM(CASE WHEN flag THEN 1 ELSE 0 END)`.
A naopak: čtyři sloupce, které vypadaly jako příznak, výčet jsou (F3.2),
takže se porovnávají s číslem, ne s `true`.

**Prázdný řetězec není NULL.** V MySQL se do `NOT NULL` sloupce zapsalo `''`
a aplikace to čte jako „nevyplněno"; v Postgresu je to pořád `''`, takže
`x IS NULL` je nepravda a `COALESCE(x, 'y')` ho nechá být. Kde dotaz testoval
„nevyplněno", musí testovat obojí (`nullif(x, '') IS NULL`).

**Velká písmena v identifikátorech.** Nezakázkovaný identifikátor Postgres
převede na malá písmena, MySQL ho nechá. Pět sloupců baseline velká písmena
má: `bank_accounts.IBAN`, `bank_accounts.SWIFT`, `devices.PPPoE_logging_in`,
`login_logs.IP_address`, `subnets.OSPF_area_id`. V syrovém SQL se musí psát
v dvojitých uvozovkách, jinak dotaz spadne na „column does not exist".
Eloquent je uvozuje sám.

**Vyhrazená slova jako jména sloupců.** Totéž, a je to zrádnější, protože
tam nepomůže ani pohled na velikost písmen: `email_queues.from`,
`email_queues.to`, `bank_statements.from`, `bank_statements.to`, `fees.from`,
`fees.to`, `dhcp_leases.end` a `device_templates.default`. `SELECT from FROM
email_queues` je v Postgresu syntaktická chyba, `SELECT "from"` projde.
Stará verze je píše bez uvozovek (`models/email_queue.php:320`).

**Zpětné apostrofy.** Identifikátor se v Postgresu uvozuje `"takto"`. Vzor
`` `tabulka` `` v novém dotazu je skoro vždy přenesený řádek staré verze.

## Co se naopak bát nemusí

`COALESCE`, `GREATEST`, `LEAST`, `NOW()`, `SUBSTRING`, `REPLACE`, `TRIM`,
`UPPER`, `LOWER` i `CAST` fungují v obou. `||` je v Postgresu spojení textu
a v MySQL logické „nebo" — v žádném dotazu staré verze ale není, takže se
nemá odkud přenést. `EXTRACT` vrací v Postgresu `numeric`, kde MySQL dávalo
celé číslo; občas to chce `::int`.

## Hlídá to kontrola, ne revize

`tools/check-conventions.php` prochází napsané řetězce v `app/`
a `database/migrations/` a vzory z tabulky **shodí build**. Čte je z AST, ne
grepem, takže komentáře a tenhle katalog jí neproleznou, a konkatenaci bere
celou, takže `"LIMIT ".$a.", ".$b` nepropadne mezi dvěma literály.

Vzory, které mají i nevinné použití — `IF(`, `LIMIT 1, 2`, `MONTH()`,
`RAND()`, `AUTO_INCREMENT`, zpětný apostrof — se hlásí jen v řetězci, který
vypadá jako dotaz: buď začíná příkazem (`SELECT`, `INSERT INTO`, `CREATE
TABLE`, …), nebo nese aspoň dvě různé části dotazu (`FROM` a `WHERE`).
Jedna sama nestačí, aby `%d year(s)` nebo „rozhodni to v průvodci
`freenetis:migrate-from-legacy`" nepadaly na slovo `year` a `from`.

V `app/Legacy/` neplatí tři z nich — zpětný apostrof, `COLLATE utf8_*`
a `MONTH()`/`YEAR()` —, protože ta vrstva se ptá staré databáze a pro ni je
to správná syntaxe. **Ostatní tam platí**: `app/Legacy/Import`
i `app/Legacy/Verify` píšou syrové SQL také do Postgresu, takže `IFNULL`
nebo `CURDATE()` jsou i tam chyba.
