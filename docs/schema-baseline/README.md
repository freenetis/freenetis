# Zadání schématu pro baseline (F1.2, F1.3)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem:

```bash
python3 docs/schema-baseline/introspect.py   # snímek běžící alpha29
python3 docs/schema-baseline/build.py        # zadání z pravidel
```

Co má baseline migrace (F2.2) postavit, sloupec po sloupci. Není to návrh: typy plynou z kapitoly 5.8 plánu, z preflightu nad kopií produkce (2026-10-03) a z naměřených dat ve snímku. Každý řádek proto nese **zdroj**; co ho nemá, je dole mezi otevřenými otázkami, ne v tabulce.

Baseline je **zdroj pravdy pro převod**: cílové schéma vzniká jen z migrací, převod do něj data jen nahrává (5.8). Přejmenování tabulek a sloupců se nedělá.

Vychází ze schématu `1.2.0~alpha29`.

## Souhrn

| verdikt | tabulek |
| --- | ---: |
| **port** | 98 |
| **převést a zahodit** | 11 |
| **nahrazuje framework** | 1 |
| **zahodit** | 17 |
| **?** | 6 |

Do baseline jde **98 tabulek a 704 sloupců**.
Rozpad: [tabulky](tables.md) · [sloupce](columns.md). Strojově čitelná podoba je v `schema-baseline.json`, snímek staré databáze v `legacy-schema.json`.

## Co se narovnává

| dnes | nově | sloupců |
| --- | --- | ---: |
| `int` | `bigint` | 261 |
| `tinyint` | `boolean` | 57 |
| `datetime` | `timestamptz` | 44 |
| `int` | `integer` | 42 |
| `tinyint` | `smallint` | 27 |
| `double` | `numeric` | 16 |
| `mediumtext` | `text` | 5 |
| `double` | `double precision` | 5 |
| `text` | `jsonb` | 4 |
| `varchar` | `inet` | 4 |
| `smallint` | `bigint` | 3 |
| `varchar` | `macaddr` | 3 |
| `varchar` | `citext` | 2 |
| `float` | `double precision` | 2 |
| `float` | `numeric` | 2 |
| `polygon` | `geometry` | 2 |
| `point` | `geometry` | 1 |
| `timestamp` | `timestamptz` | 1 |
| `binary` | `bytea` | 1 |
| `linestring` | `geometry` | 1 |
| `int` | `numeric` | 1 |
| `varchar` | `text` | 1 |

## Sloupce, které musí začít připouštět NULL

Dnes jsou `NOT NULL` a drží `0000-00-00`, které v Postgresu neexistuje. Baseline je musí mít nullable, jinak se převod zastaví na datech, která preflight označil za deterministicky převeditelná.

| sloupec | proč |
| --- | --- |
| `jobs.date` | `0000-00-00` v 25 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `members.leaving_date` | `0000-00-00` v 3486 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `members_whitelists.since` | `0000-00-00` v 3958 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `monitor_hosts.last_attempt_date` | `0000-00-00` v jednom řádku se převádí na NULL, takže sloupec musí NULL připouštět |

## Cizí klíče

Deklarovaných je dnes **168** na tabulkách, které jdou do baseline, takže D6 je krátký seznam, ne celé schéma. Doplnit zbývá **10** vazeb: u 6 se cíl odvodí ze jména, 1 míří na tabulku, která zaniká, a u 3 se cíl ze jména odvodit nedá — ty patří do ručně sestavené mapy, kterou si vyžádal preflight. Polymorfní vazby (D4) mezi nimi nejsou — ty cizí klíč mít nemohou.

Zavedení klíče se zastaví na osiřelých řádcích — viz otevřenou otázku níže.

| sloupec | cíl |
| --- | --- |
| `api_accounts.user_id` | `users` |
| `approval_types.aro_group_id` | `aro_groups` — **zaniká** |
| `device_active_links_map.device_id` | `devices` |
| `email_queues.message_id` | `messages` |
| `fees.special_type_id` | **neurčeno** |
| `keys.sequence_id` | `sequences` |
| `logs.user_id` | `users` |
| `subnets.OSPF_area_id` | **neurčeno** |
| `transfers.previous_transfer_id` | `transfers` |
| `votes.fk_id` | **neurčeno** |

Polymorfní (`morphTo()`, zdroj kapitola 11 (D4)):

- `logs.object_id` — `table_name` + `object_id`, v Eloquentu `morphTo()`
- `watchers.aro_id` — `aro_type` + `aro_id`, kdo sleduje
- `watchers.fk_id` — `type` + `fk_id`, co sleduje

### Vazby na tabulky, které zanikají

Tyhle klíče jsou dnes deklarované a jejich cíl v novém schématu nevzniká. Baseline je buď nesmí převzít, nebo musí sloupec mířit jinam — u oprávnění na role spatie (F2b.4). Jsou to 3 vazby.

| sloupec | míří na | co se s cílem děje |
| --- | --- | --- |
| `file_categories_permissions.aro_group_id` | `aro_groups` | **převést a zahodit** |
| `files_permissions.aro_group_id` | `aro_groups` | **převést a zahodit** |
| `votes.aro_group_id` | `aro_groups` | **převést a zahodit** |

## Sloupce, kde data narážejí na deklarovanou délku

Nejdelší uložená hodnota je přesně tak dlouhá, kolik sloupec dovolí — tam, kde šířka není daná formátem, stará verze mlčky zkracuje. U `country_iso`, `api_accounts.token` nebo MAC adresy je to tvar hodnoty, ne zkrácení; zajímavé jsou volné texty.

Jedno z toho Postgres vyřeší sám: `text` v něm strop nemá, zatímco MySQL `TEXT` končí na 65 535 znacích, do kterých dnes `email_queues.body` naráží ve 2,65 mil. řádků. Uříznutý obsah se tím ale nevrátí.

| sloupec | dnes | nejdelší hodnota | řádků |
| --- | --- | ---: | ---: |
| `email_queues.body` | `text` | 65535 | 2654220 |
| `email_queues.body_plain_text` | `text` | 65535 | 2654220 |
| `transfers.text` | `varchar(254)` | 254 | 573384 |
| `login_logs.IP_address` | `varchar(15)` | 15 | 80019 |
| `sms_messages.text` | `varchar(800)` | 800 | 34497 |
| `devices.comment` | `varchar(254)` | 254 | 6049 |
| `variable_symbols.variable_symbol` | `varchar(10)` | 10 | 5476 |
| `tickets.title` | `varchar(40)` | 40 | 5184 |
| `tickets.phone` | `varchar(20)` | 20 | 5184 |
| `users.password_request` | `varchar(10)` | 10 | 5162 |
| `links.name` | `varchar(100)` | 100 | 4347 |
| `files.mime` | `varchar(50)` | 50 | 2887 |
| `local_subnets.netmask` | `varchar(15)` | 15 | 1593 |
| `job_reports.type` | `char(7)` | 7 | 1457 |
| `connection_requests.mac_address` | `varchar(17)` | 17 | 678 |
| `subnets.netmask` | `varchar(15)` | 15 | 667 |
| `countries.country_iso` | `char(3)` | 3 | 234 |
| `countries.country_code` | `varchar(4)` | 4 | 234 |
| `user_favourite_pages.page` | `varchar(255)` | 255 | 76 |
| `api_accounts.token` | `char(32)` | 32 | 18 |
| `invoices.currency` | `varchar(3)` | 3 | 1 |

## Řazení a porovnávání textu (F1.3)

MySQL řadilo `utf8_czech_ci`, PostgreSQL by bez kolace řadil podle bajtů a `Čapek` by skončil za `Žák`. Měřeno 2026-10-02: `č`, `ř`, `š`, `ž` jsou samostatná písmena, `a` = `á`.

**Identita** (`citext`): `users.login`, `api_accounts.username`. Preflight ověřil, že sloučení velkých a malých písmen nezpůsobí kolizi.

**Řazení jako jména** (kolace `cs-CZ-x-icu`): `users.name`, `users.middle_name`, `users.surname`, `members.name`, `towns.town`, `towns.quarter`, `streets.street`, `address_points.name`, `devices.name`, `clouds.name`, `keys.name`, `materials.name`, `countries.country_name`.

Zdroj: kapitola 5.8 (F1.3).

## Čeká na rozhodnutí

Plán tohle nepokrývá a je to volba, ne fakt. Každá položka zastaví baseline na konkrétním sloupci nebo tabulce, takže je levnější ji zavřít teď než uprostřed migrace.

### Tabulky bez verdiktu

| tabulka | řádků | co se o ní ví |
| --- | ---: | --- |
| `bth` | 29 | 29 řádků, sloupce `ulice`, `od`, `do`; čte je pohled `bth_lidi`. Kapitola 8 to nepokrývá a v modulech se to nejmenuje. |
| `cash` | 0 | prázdná, sloupce `member_id`, `transfer_id`. Patří k financím, které se portují, ale nemá data ani zřejmé použití. |
| `ip_addresses_traffics` | 8920 | 8920 řádků se stejnými sloupci jako `members_traffics_*`, které 8.2 ruší s ulogd. Jmenovitě uvedená ale není. |
| `iptv` | 474 | 474 řádků na MyISAM, sloupce `name`, `login`. Modul `iptv` není v 8.1 ani v 8.2. |
| `private_users_contacts` | 559 | 559 řádků. 8.2 ruší `private_phone_contacts`, tabulka se ale jmenuje jinak a váže `users` na `contacts`, ne na telefonní fakturaci. |
| `users_old` | 2859 | 2859 řádků, struktura shodná s `users` (16 sloupců). Vypadá jako pozůstatek staré migrace, ne jako živá tabulka. |

### Typy sloupců

**Jeden sloupec `cidr`, nebo dva `inet`?** — Kapitola 5.8 posílá subnety na `cidr`, jenže síť a maska jsou dnes dva sloupce a `cidr` je nese v jednom. Sloučit znamená sloupec zrušit, což je přejmenování schématu — a to se podle téže kapitoly nedělá. Druhá možnost je nechat dva sloupce `inet` a `cidr` přidat až samostatnou migrací po 2.0.0.

Týká se: `subnets.network_address`, `subnets.netmask`, `local_subnets.network_address`, `local_subnets.netmask`.

**Číslo faktury a symboly: `text`, nebo `bigint`?** — Jsou dnes `double`, tedy ani jedno. U `variable_symbols.variable_symbol` rozhodl preflight pro `text` kvůli úvodním nulám; tyhle čtyři sloupce mají stejný problém, ale kapitola o nich nemluví. Tabulka má jeden řádek.

Týká se: `invoices.invoice_nr`, `invoices.var_sym`, `invoices.con_sym`, `invoices.order_nr`.

**Množství a hodiny: jaká přesnost `numeric`?** — Nejsou to peníze, takže `numeric(14, 2)` pro ně neplatí, ale `double` jim také nesvědčí — `jobs.hours` je v preflightu mezi sloupci, které se zaokrouhlují. Potřebují vlastní přesnost, třeba `numeric(12, 3)`.

Týká se: `invoice_items.quantity`, `job_report_materials.quantity`, `jobs.hours`.

**Kontakt jako `citext`?** — Sloupec drží e-maily i telefony podle `type`. Preflight ověřil, že e-maily nekolidují (5351 hodnot, 5335 odlišných, shodné i binárně), ale `citext` by platil i pro telefonní čísla, kde nemá význam.

Týká se: `contacts.value`.

**Jméno klíče jako `citext`?** — Preflight ho měřil mezi identitami (146 hodnot, žádná kolize), ale jméno klíče není přihlašovací údaj; `citext` by změnil chování kontroly unikátnosti.

Týká se: `keys.name`.

### Struktura

**Primární klíč pro šest tabulek bez něj** — `address_points_files`, `device_active_links_map`, `dns_zones_map`, `logs`, `tickets_files`, `tickets_users` nemají PK (zbylé dvě z osmi se zahazují). Kapitola 5.8 říká, že baseline PK doplní, ale ne jaký: složený z existujících sloupců, nebo nový `id`? U `logs` (132 838 řádků, partitionovaná) to souvisí s tím, že partitioning v Postgresu vyžaduje partiční klíč v PK.

**Osiřelé vazby před zavedením cizích klíčů** — Preflight našel 5765 řádků, které po zavedení FK neprojdou — z toho 5709 je `device_active_links_map.device_id`. Převod se u nich zastaví a čeká na zápis v `resolutions`; rozhodnutí (smazat řádek, nebo vazbu vynulovat) ale v plánu není.

**Unikátní index na `ip_addresses.ip_address`** — Deset řádků sdílí adresu s jiným. Dokud index není unikátní, převod projde; s ním se zastaví. Kapitola 5.8 to jmenuje jako podmíněný nález, nerozhoduje ho.

**`votes.fk_id` — polymorfní vazba, nebo cizí klíč?** — Tabulka má `type` + `fk_id` stejně jako `watchers`, jenže D4 mezi polymorfními vazbami jmenuje `logs`, `watchers`, `comments_threads` a `log_queues`, nikoliv `votes` (12 128 řádků). Na odpovědi visí, jestli sloupec dostane cizí klíč, nebo `morphTo()`.

**`users.application_password` — zůstává?** — `varchar(50)`, v datech nejdéle 24 znaků. Kapitola 8.2 ruší `mobile_app`, která bývala jeho hlavním konzumentem; jestli ho používá ještě něco jiného, plán neříká. Pokud zůstane, platí pro něj totéž co pro `password` — musí unést dnešní hash.

**Partitioning `logs`** — Dnes ruční přes `TO_DAYS()` skládané cronem. Kapitola 5.8 chce deklarativní partitioning, neříká ale rozsah oddílu ani jak dlouho se oddíly drží.

### Sloupce, které nepokrývá žádné pravidlo

Generátor je nechal na výchozím typu a označil v [columns.md](columns.md):

`invoice_items.quantity (double)`, `invoices.con_sym (double)`, `invoices.invoice_nr (double)`, `invoices.order_nr (double)`, `invoices.var_sym (double)`, `job_report_materials.quantity (float)`, `jobs.hours (float)`

