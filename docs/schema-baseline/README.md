# Zadání schématu pro baseline (F1.2, F1.3)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem:

```bash
python3 docs/schema-baseline/introspect.py   # snímek staré databáze; ten v repu je z 1.2.0~alpha29
python3 docs/schema-baseline/build.py        # zadání z pravidel
```

Co má baseline migrace (F2.2) postavit, sloupec po sloupci. Není to návrh: typy plynou z kapitoly 5.8 plánu, z preflightu nad kopií produkce (2026-10-03) a z naměřených dat ve snímku. Každý řádek proto nese **zdroj**; co ho nemá, je dole mezi otevřenými otázkami, ne v tabulce.

Baseline je **zdroj pravdy pro převod**: cílové schéma vzniká jen z migrací, převod do něj data jen nahrává (5.8). Přejmenování tabulek a sloupců se nedělá.

Vychází ze snímku schématu `1.2.0~alpha29`. Převod přijímá `1.2.0~alpha32`. Mezi tím a snímkem stojí tři verze staré řady a ani jedna se baseline nedotkla: `alpha30` rozšířila `login_logs.IP_address` z `varchar(15)` na `varchar(45)` — uříznuté adresy v datech tím ale nezmizely, pozná je `AddressCheck` z hodnoty — `alpha31` změnila jen data ve `messages` a `alpha32` rozšířila `email_queues.body` na `MEDIUMTEXT`, kde cíl stropem netrpí. Stará řada žije dál, takže zámek se bude posouvat: každý `db_upgrades` nad ním se nejdřív přečte a rozhodne, co se schématem dělá, a teprve pak se zvedne (rozhodnuto 2026-11-14).

## Souhrn

| verdikt | tabulek |
| --- | ---: |
| **port** | 97 |
| **převést a zahodit** | 13 |
| **nahrazuje framework** | 1 |
| **zahodit** | 22 |

Do baseline jde **97 tabulek a 709 sloupců**.
Rozpad: [tabulky](tables.md) · [sloupce](columns.md). Strojově čitelná podoba je v `schema-baseline.json`, snímek staré databáze v `legacy-schema.json`.

## Co se narovnává

| dnes | nově | sloupců |
| --- | --- | ---: |
| `int` | `bigint` | 257 |
| `tinyint` | `boolean` | 52 |
| `datetime` | `timestamptz` | 44 |
| `int` | `integer` | 42 |
| `tinyint` | `smallint` | 30 |
| `double` | `numeric` | 17 |
| `—` | `timestamptz` | 9 |
| `mediumtext` | `text` | 5 |
| `varchar` | `citext` | 4 |
| `text` | `jsonb` | 4 |
| `varchar` | `inet` | 4 |
| `float` | `numeric` | 4 |
| `smallint` | `bigint` | 3 |
| `varchar` | `macaddr` | 3 |
| `double` | `bigint` | 2 |
| `double` | `text` | 2 |
| `varchar` | `cidr` | 2 |
| `polygon` | `geometry` | 2 |
| `varchar` | `text` | 2 |
| `point` | `geometry` | 1 |
| `timestamp` | `timestamptz` | 1 |
| `int` | `smallint` | 1 |
| `binary` | `bytea` | 1 |
| `linestring` | `geometry` | 1 |
| `int` | `numeric` | 1 |
| `—` | `bigint` | 1 |
| `—` | `varchar` | 1 |

## Sloupce, které musí začít připouštět NULL

Dnes jsou `NOT NULL` a drží `0000-00-00`, které v Postgresu neexistuje. Baseline je musí mít nullable, jinak se převod zastaví na datech, která preflight označil za deterministicky převeditelná.

| sloupec | proč |
| --- | --- |
| `address_points_files.address_point_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `address_points_files.file_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `device_active_links_map.device_active_link_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `device_active_links_map.device_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `device_active_links_map.type` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `dns_zones_map.dns_zone_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `dns_zones_map.ip_address_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `files.path` | prázdný klíč znamená, že obsah k dispozici není — při převodu na disku chyběl; záznam o souboru se kvůli tomu nemaže |
| `jobs.date` | `0000-00-00` v 25 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `login_logs.IP_address` | adresu, kterou nikdo nezná, nese NULL — 1 587 záznamů má IPv6 uříznutou starým `varchar(15)` a celá se z ní sestavit nedá; přihlášení se kvůli své adrese nemaže. Jedna uříznutá hodnota (`2a09:bac0:114::`, 1 řádek) se trefila do `::`, takže jako adresa platná je a převede se — ukazuje ale na kratší prefix, než odkud se někdo přihlásil |
| `logs.id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `members.leaving_date` | `0000-00-00` v 3486 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `members_whitelists.since` | `0000-00-00` v 3958 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `monitor_hosts.last_attempt_date` | `0000-00-00` v jednom řádku se převádí na NULL, takže sloupec musí NULL připouštět |
| `tickets_files.ticket_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tickets_files.file_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tickets_users.ticket_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tickets_users.user_id` | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |

## Cizí klíče

Deklarovaných je dnes **169** na tabulkách, které jdou do baseline, takže D6 je krátký seznam, ne celé schéma. Doplnit zbývá **2** vazeb: u 0 se cíl odvodí ze jména a 2 míří na tabulku, která zaniká. Polymorfní vazby cizí klíč mít nemohou a sloupce, které na `_id` jen končí, mezi nimi nejsou.

Zavedení klíče se zastaví na osiřelých řádcích; to neřeší baseline, ale převod — viz Nálezy.

| sloupec | cíl |
| --- | --- |
| `approval_types.aro_group_id` | `aro_groups` — **zaniká** |
| `votes.aro_group_id` | `aro_groups` — **zaniká** |

Polymorfní vazby cizí klíč mít nemohou — v Eloquentu je to `morphTo()`:

- `logs.object_id` — `table_name` + `object_id` (kapitola 11 (D4))
- `votes.fk_id` — `type` + `fk_id`; `Vote_Model` má `WORK = 1` (`jobs`), `WORK_REPORT = 2` (`job_reports`) a `REQUEST = 3` (`requests`), v datech jsou typy 1 (12 059 řádků) a 3 (69). D4 ji nejmenuje, je to ale tentýž tvar jako `watchers` (rozhodnuto 2026-10-20)
- `watchers.aro_id` — `aro_type` + `aro_id`, kdo sleduje (kapitola 11 (D4))
- `watchers.fk_id` — `type` + `fk_id`, co sleduje (kapitola 11 (D4))

### Vazby na tabulky, které zanikají

Tyhle klíče jsou dnes deklarované a jejich cíl v novém schématu nevzniká. Baseline je buď nesmí převzít, nebo musí sloupec mířit jinam — u oprávnění na role spatie (F2b.4). Jsou to 0 vazby.

| sloupec | míří na | co se s cílem děje |
| --- | --- | --- |
| — | — | žádná |

### Klíče, které míří jinam, než říká sloupec

Jméno sloupce nese jednu tabulku, deklarovaný klíč ukazuje na druhou. Baseline ho přesměruje tam, kam patří podle toho, jak sloupec používá aplikace.

| sloupec | míří v baseline na | proč |
| --- | --- | --- |
| `requests.comments_thread_id` | `comments_threads` | stará verze míří na `comments` (`db_upgrades/upgrade_1.1.0.php:430`), ale sloupec nese vlákno a aplikace ho tak používá (`controllers/requests.php:909` čte komentáře vlákna, `:921` odkazuje na `comments/add/<id>`); na kopii produkce má hodnotu 14 z 59 žádostí a všech 14 existuje i v `comments_threads`. Ponechaný klíč by při `ON DELETE SET NULL` odpojil vlákno žádosti ve chvíli, kdy zmizí komentář s týmž číslem |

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
| `job_reports.type` | `char(7)` | 7 | 1457 |
| `connection_requests.mac_address` | `varchar(17)` | 17 | 678 |
| `countries.country_iso` | `char(3)` | 3 | 234 |
| `countries.country_code` | `varchar(4)` | 4 | 234 |
| `user_favourite_pages.page` | `varchar(255)` | 255 | 76 |
| `api_accounts.token` | `char(32)` | 32 | 18 |
| `invoices.currency` | `varchar(3)` | 3 | 1 |

## Řazení a porovnávání textu (F1.3)

MySQL řadilo `utf8_czech_ci`, PostgreSQL by bez kolace řadil podle bajtů a `Čapek` by skončil za `Žák`. Měřeno 2026-10-02: `č`, `ř`, `š`, `ž` jsou samostatná písmena, `a` = `á`.

**Porovnání bez ohledu na velikost písmen** (`citext`): `users.login`, `api_accounts.username`, `contacts.value`, `keys.name`. Preflight ověřil, že sloučení velkých a malých písmen nezpůsobí kolizi.

**Řazení jako jména** (kolace `cs-CZ-x-icu`): `users.name`, `users.middle_name`, `users.surname`, `members.name`, `towns.town`, `towns.quarter`, `streets.street`, `address_points.name`, `devices.name`, `clouds.name`, `keys.name`, `materials.name`, `countries.country_name`.

Zdroj: kapitola 5.8 (F1.3).

## Co baseline doplňuje

### Primární klíče

Šest tabulek dnes PK nemá. Měřeno na snímku: žádná z kombinací nemá duplikát, takže klíč jde postavit z existujících sloupců a nový `id` se nikam nepřidává. Zdroj: kapitola 5.8, rozhodnuto 2026-10-20, snímek alpha29.

| tabulka | klíč | ověřeno |
| --- | --- | --- |
| `address_points_files` | `address_point_id`, `file_id` | 1212 řádků, 1212 kombinací |
| `device_active_links_map` | `device_active_link_id`, `device_id`, `type` | 16 043 řádků, 16 043 kombinací |
| `dns_zones_map` | `dns_zone_id`, `ip_address_id` | prázdná |
| `logs` | `id` | 132 838 řádků, 132 838 hodnot `id` — sloupec existuje, chybí jen index |
| `tickets_files` | `ticket_id`, `file_id` | 412 řádků, 412 kombinací |
| `tickets_users` | `ticket_id`, `user_id` | 15 023 řádků, 15 023 kombinací |

### Unikátní indexy

| sloupec | proč | zdroj |
| --- | --- | --- |
| `ip_addresses.ip_address` | adresa má být jedinečná; deset řádků ji dnes sdílí s jiným, což `legacy:preflight` vypíše a nabídne možnosti se zápisem do `resolutions` | rozhodnuto 2026-10-20, preflight 2026-10-03 |

### Obyčejné indexy

Co stará verze nemá a baseline přidává, a co naopak ruší.

| sloupec | je, nebo není | proč | zdroj |
| --- | --- | --- | --- |
| `logs.time` | přidán | partitioning se nepřenáší a maže se místo něj plánovaným `DELETE` podle `time`; bez indexu je to sekvenční čtení celé tabulky | rozhodnuto 2026-10-20, snímek alpha29 |
| `logs.id` | zrušen | `logs` dnes primární klíč nemá a `id` nese obyčejný index; v baseline je `id` primární klíč, takže by nad týmž sloupcem stály dva indexy — a to u tabulky s nejvyšším obratem zápisů | rozhodnuto 2026-10-20, snímek alpha29 |

### Sloupce, které v baseline nevznikají

Tabulka se portuje, sloupec ne. Není to přejmenování — obsah přechází jinam a dva zdroje pravdy o téže hodnotě nevznikají. Zdroj: kapitola 5.8, rozhodnuto 2026-10-20.

| sloupec | kam se poděl |
| --- | --- |
| `local_subnets.netmask` | obsah přechází do `network_address` jako prefix `cidr`, stejně jako u `subnets` |
| `subnets.netmask` | obsah přechází do `network_address` jako prefix `cidr`; dva zdroje pravdy o téže masce nevznikají |

### Údržba místo partitioningu

**`logs`** — bez partitioningu — index na `time` a naplánovaný `DELETE … WHERE time < now() - interval '31 days'`.

Stará verze má denní oddíly přes `TO_DAYS()`, které cron přidává a po 31 dnech zahazuje. Na 132 838 řádcích ve 42 dnech je partitioning režie navíc — v MySQL byl jen proto, že `DROP PARTITION` je levnější než `DELETE` (rozhodnuto 2026-10-20, snímek alpha29).

## Měkké mazání

Stará verze maže natvrdo a cestu zpátky nemá: `logs` smazání zaznamená (`action = 2`), ale obsah řádku v `values` neukládá a log drží 31 dní. `deleted_at` proto dostávají rodiče, jejichž smazání kaskáduje dál. Zdroj: rozhodnuto 2026-10-20.

| tabulka | proč |
| --- | --- |
| `address_points` | kaskáduje do vazeb na kontakty a soubory |
| `devices` | 27 smazání za 42 dní; kaskáduje do `ifaces`, `device_admins`, `device_engineers`, `dhcp_leases` a `monitor_hosts` |
| `files` | řádek nese cestu k souboru na disku, takže smazání bez stopy znamená osiřelý soubor, nebo ztracený obsah |
| `ifaces` | 53 smazání za 42 dní; kaskáduje do `ifaces_vlans`, `ifaces_relationships` a `ip_addresses` |
| `members` | smazání kaskáduje do 14 tabulek včetně `users` a `invoices` |
| `subnets` | 60 smazání za 42 dní; kaskáduje do pěti tabulek |
| `tickets` | kaskáduje do `tickets_comments`, `tickets_changes`, `tickets_files` a `tickets_users` |
| `users` | smazání kaskáduje do 20 tabulek včetně `jobs`, `job_reports`, `sms_messages` a `mail_messages`, tedy do historie práce |
| `vlans` | kaskáduje do `ifaces_vlans`; archivace je nechá, takže obnova vrátí VLAN na porty. Tag uvolní částečný index (F4.14) |

Kde se naopak **nedělá**, aby se to nerozhodovalo znovu:

| tabulka | proč ne |
| --- | --- |
| `accounts` | totéž co u `transfers` |
| `bank_transfers` | totéž co u `transfers` |
| `invoices` | totéž co u `transfers` |
| `ip_addresses` | adresa má unikátní index a smazání ji má **uvolnit**; měkce smazaná by zůstala obsazená |
| `transfers` | u peněz je měkce smazaný záznam past — převod ověřuje shodu zůstatků na haléř a `deleted_at` dělá otázku, jestli se řádek počítá. Mazání se zakazuje v Policy, ne sloupcem |

Unikátní indexy zůstávají plné (`users.login`, `members.sequence_number`): login se nemá recyklovat a číslo člena je historický údaj. Měkce smazaný řádek si hodnotu drží. Ostatní jedinečné hodnoty archivovaných modelů hlídá částečný index (`docs/deleting.md`); `files.path` jedinečný není od migrace `2026_10_27_110000`.

## Nálezy

Nejsou to rozhodnutí o schématu, ale je potřeba o nich vědět.

**Osiřelé vazby a duplicitní adresy neřeší baseline, ale převod** — Preflight našel 5765 řádků, které po zavedení cizích klíčů neprojdou — 5709 z nich je `device_active_links_map.device_id`. Baseline klíč deklaruje; na datech se zastaví `legacy:preflight`, vypíše je a nabídne možnosti, a rozhodnutí se zapíše do `resolutions`, takže zkušební i ostrý běh dopadnou stejně. Stejně se řeší deset duplicitních IP. Platí to pro každou instalaci, ne jen pro tuhle.

**`device_active_links_map.device_id` není jeden cíl, rozhoduje `type`** — Stará verze tam cizí klíč nemá a podle `type` mění join: 1 je `devices`, 2 je `device_templates` (`models/device_active_link.php:203`, tytéž konstanty při každém zápisu). Baseline klíč na `devices` doplnila, takže z 5715 řádků, které po jeho zavedení neprojdou, je 5423 opravdu osiřelých (zařízení už není), ale **292 jsou platné odkazy na šablony** — ty by se smazaly jako odpad. Vrstva vztahů proto obě strany filtruje na typ 1 (F3.1), šablonová strana vztah nemá. Jak s tím naložit ve schématu — polymorfní sloupec jako `watchers.fk_id`, dva sloupce, nebo přijmout ztrátu 296 řádků — je otevřené rozhodnutí, ne nález převodu.

**`users.application_password` je v databázi v otevřené podobě** — Není to pozůstatek `mobile_app`. Je to heslo pro služby za RADIUSem (VPN, aktivní prvky), nastavuje se z karty člena a nápověda staré verze sama říká, že se ukládá nezašifrované — RADIUS ho jinak použít neumí. `varchar(50)` mu proto stačí, hash to není. Jestli s tím jde něco udělat, je samostatná otázka mimo přepis schématu.

**`email_queues.body` naráží na strop MySQL `TEXT`** — Ve 2,65 mil. řádků je nejdelší hodnota přesně 65 535 znaků, takže část odeslaných e-mailů je dnes uříznutá. V Postgresu `text` strop nemá a nové zprávy se zkracovat přestanou; uříznutý obsah se ale nevrátí.

## Čeká na rozhodnutí

Nic — každá tabulka má verdikt a každý sloupec cílový typ se zdrojem.

