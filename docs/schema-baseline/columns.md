# Sloupce (F1.2, F1.3)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem `python3 docs/schema-baseline/build.py`.

Cílový typ každého sloupce, který jde do baseline. Sloupce zahozených tabulek tu nejsou — v novém schématu nevzniknou.

`null` je cílová nullabilita; kde se liší od staré, stojí důvod u sloupce. `řazení` je kolace ICU pro sloupce, které se řadí jako jména (F1.3).

## `account_attributes`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(230)` | `varchar(230)` | ano | — | — |
| `type` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `kind` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `activity` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `track_balance` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `line` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `line_short` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `line_credits` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `line_credits_short` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `comment` | `varchar(255)` | `varchar(255)` | ano | — | — |

## `accounts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `account_attribute_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `balance` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `comment` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `comments_thread_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `accounts_bank_accounts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `bank_account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `address_points`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ano | `cs-CZ-x-icu` | — |
| `country_id` | `smallint(6)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `town_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `street_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `street_number` | `varchar(50)` | `varchar(50)` | ano | — | — |
| `gps` | `point` | `geometry(Point, 4326)` | ano | — | bod adresy; PostGIS nahrazuje prostorové typy MySQL a převod Křovák ↔ WGS84 (ST_Transform) ruší proj4php |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: kaskáduje do vazeb na kontakty a soubory |

## `address_points_contacts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `address_point_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `contact_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `address_points_files`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `address_point_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `file_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `allowed_subnets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `subnet_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `last_update` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `allowed_subnets_counts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `count` | `int(11)` | `integer` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `api_account_logs`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `api_account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `int(11)` | `integer` | ne | — | — |
| `date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `description` | `text` | `text` | ano | — | — |
| `responsible_user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `api_accounts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `username` | `varchar(50)` | `citext` | ne | — | porovnání se pod `utf8_czech_ci` nedívalo na velikost písmen a nová verze to má dělat taky; preflight ověřil, že sloučení nezpůsobí kolizi (`users.login` 5151 hodnot, `contacts.value` 5351, `keys.name` 146, `api_accounts.username` 18 — nikde žádnou) |
| `token` | `char(32)` | `char(32)` | ne | — | — |
| `notification_token` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `enabled` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `readonly` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `allowed_paths` | `text` | `text` | ne | — | — |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `approval_template_items`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `approval_template_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `approval_type_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `priority` | `int(11)` | `integer` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `approval_templates`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `comment` | `mediumtext` | `text` | ne | — | — |
| `state` | `int(11)` | `integer` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `approval_types`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `comment` | `mediumtext` | `text` | ne | — | — |
| `type` | `int(11)` | `integer` | ne | — | — |
| `majority_percent` | `int(11)` | `integer` | ne | — | — |
| `aro_group_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `interval` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `default_vote` | `tinyint(1)` | `smallint` | ano | — | tabulka je prázdná, rozsah hodnot se nedá změřit |
| `min_suggest_amount` | `int(11)` | `integer` | ne | — | — |
| `one_vote` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `bank_accounts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(254)` | `varchar(254)` | ne | — | — |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `account_nr` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `bank_nr` | `varchar(20)` | `varchar(20)` | ano | — | — |
| `type` | `int(11)` | `integer` | ne | — | — |
| `settings` | `text` | `jsonb` | ano | — | dotazovatelné a indexovatelné; preflight ověřil, že sloupce nemají vadu |
| `IBAN` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `SWIFT` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `bank_accounts_automatical_downloads`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `bank_account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `smallint(6)` | `smallint` | ne | — | — |
| `attribute` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `email_enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `sms_enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `bank_statements`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `bank_account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `statement_number` | `int(11)` | `integer` | ano | — | — |
| `type` | `varchar(40)` | `varchar(40)` | ano | — | — |
| `from` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `to` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `opening_balance` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `closing_balance` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `bank_transfers`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `origin_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `destination_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `transfer_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `bank_statement_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `transaction_code` | `bigint(20)` | `bigint` | ano | — | — |
| `number` | `int(11)` | `integer` | ano | — | — |
| `variable_symbol` | `bigint(20)` | `bigint` | ano | — | — |
| `constant_symbol` | `bigint(20)` | `bigint` | ano | — | — |
| `specific_symbol` | `bigint(20)` | `bigint` | ano | — | — |
| `comment` | `varchar(250)` | `varchar(250)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `clouds`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(50)` | `varchar(50)` | ne | `cs-CZ-x-icu` | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `clouds_subnets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `cloud_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `subnet_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `clouds_users`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `cloud_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `comments`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comments_thread_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `text` | `text` | `text` | ne | — | — |
| `datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `comments_threads`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `connection_requests`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `added_user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `decided_user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `state` | `int(11)` | `integer` | ano | — | — |
| `created_at` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `decided_at` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `ip_address` | `varchar(39)` | `inet` | ne | — | adresa jako `inet` je indexovatelná, nejde do ní uložit nesmysl a dotaz „která adresa patří do subnetu“ je operátor `<<=` |
| `subnet_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `mac_address` | `varchar(17)` | `macaddr` | ne | — | normalizace tvaru a validace zadarmo v databázi |
| `device_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_type_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_template_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `text` | `text` | ano | — | — |
| `comments_thread_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `contacts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `int(11)` | `integer` | ne | — | — |
| `value` | `varchar(255)` | `citext` | ano | — | porovnání se pod `utf8_czech_ci` nedívalo na velikost písmen a nová verze to má dělat taky; preflight ověřil, že sloučení nezpůsobí kolizi (`users.login` 5151 hodnot, `contacts.value` 5351, `keys.name` 146, `api_accounts.username` 18 — nikde žádnou) |
| `verify` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `contacts_countries`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `contact_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `country_id` | `smallint(6)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `countries`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `smallint(6)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `country_name` | `varchar(100)` | `varchar(100)` | ne | `cs-CZ-x-icu` | — |
| `country_iso` | `char(3)` | `char(3)` | ne | — | — |
| `country_code` | `varchar(4)` | `varchar(4)` | ne | — | — |
| `enabled` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |

## `device_active_links`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `url_pattern` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `name` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `title` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `show_in_user_grid` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `show_in_grid` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `as_form` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `device_active_links_map`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `device_active_link_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `device_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `type` | `smallint(6)` | `smallint` | ne | — | patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `device_admins`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `device_engineers`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `device_templates`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `enum_type_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(80)` | `varchar(80)` | ne | — | — |
| `values` | `text` | `jsonb` | ne | — | dotazovatelné a indexovatelné; preflight ověřil, že sloupce nemají vadu |
| `default` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `autobackup_type` | `smallint(6)` | `smallint` | ano | — | — |

## `devices`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `address_point_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ano | `cs-CZ-x-icu` | — |
| `type` | `int(11)` | `integer` | ne | — | — |
| `trade_name` | `varchar(50)` | `varchar(50)` | ano | — | — |
| `operating_system` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `PPPoE_logging_in` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `login` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `password` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `access_time` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `price` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `payment_rate` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `buy_date` | `date` | `date` | ano | — | — |
| `comment` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `autobackup_type` | `smallint(6)` | `smallint` | ano | — | — |
| `autobackup_state` | `smallint(6)` | `smallint` | ano | — | — |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: 27 smazání za 42 dní; kaskáduje do `ifaces`, `device_admins`, `device_engineers`, `dhcp_leases` a `monitor_hosts` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `dhcp_leases`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ip_address` | `varchar(15)` | `inet` | ne | — | adresa jako `inet` je indexovatelná, nejde do ní uložit nesmysl a dotaz „která adresa patří do subnetu“ je operátor `<<=` |
| `mac_address` | `varchar(20)` | `macaddr` | ne | — | normalizace tvaru a validace zadarmo v databázi |
| `hostname` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `start` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `end` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `count` | `int(11)` | `integer` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `dns_records`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `dns_zone_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `ttl` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `type` | `varchar(10)` | `varchar(10)` | ne | — | — |
| `value` | `text` | `text` | ne | — | — |
| `param` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `dns_zones`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `zone` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `fqdn` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `ttl` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `nameserver` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `email` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `sn` | `varchar(12)` | `varchar(12)` | ne | — | — |
| `refresh` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `retry` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `expire` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `nx` | `varchar(30)` | `varchar(30)` | ne | — | — |
| `ip_address_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `access_time` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `dns_zones_map`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `dns_zone_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `ip_address_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `email_queues`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `message_id` | `text` | `text` | ano | — | — |
| `prev_email_queue_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `from` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `from_name` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `to` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `to_name` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `subject` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `body` | `text` | `text` | ne | — | — |
| `body_plain_text` | `text` | `text` | ano | — | — |
| `state` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `access_time` | `timestamp` | `timestamptz` | ne | — | — |
| `create_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `hash` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `enum_type_names`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type_name` | `varchar(255)` | `varchar(255)` | ne | — | — |

## `enum_types`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `value` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `read_only` | `tinyint(1)` | `boolean` | ano | — | drží jen 0 a 1 |

## `fees`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `readonly` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `fee` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `from` | `date` | `date` | ne | — | — |
| `to` | `date` | `date` | ne | — | — |
| `type_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `special_type_id` | `int(11)` | `smallint` | ano | — | nese výčet ze `Fee_Model`, ne identifikátor řádku |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `file_categories`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `type` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `file_category_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `created` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `creator_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `edited` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `files`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `comment` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `file_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `mime` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `size` | `bigint(20)` | `bigint` | ne | — | — |
| `hash` | `binary(20)` | `bytea` | ne | — | binary(20) je SHA-1 obsahu; nové úložiště pojmenovává soubory podle SHA-256, sloupec ale zůstává jako otisk staré instalace |
| `path` | `varchar(255)` | `varchar(255)` | ano | — | prázdný klíč znamená, že obsah k dispozici není — při převodu na disku chyběl; záznam o souboru se kvůli tomu nemaže |
| `created` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `creator_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `edited` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `file_category_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `email_queue_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: řádek nese cestu k souboru na disku, takže smazání bez stopy znamená osiřelý soubor, nebo ztracený obsah |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `ifaces`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `int(11)` | `integer` | ne | — | — |
| `device_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `link_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `mac` | `varchar(20)` | `macaddr` | ano | — | normalizace tvaru a validace zadarmo v databázi |
| `name` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `number` | `int(11)` | `integer` | ano | — | — |
| `wireless_mode` | `int(11)` | `integer` | ano | — | — |
| `wireless_antenna` | `int(11)` | `integer` | ano | — | — |
| `wireless_antenna_gain` | `int(11)` | `integer` | ano | — | — |
| `wireless_antenna_azimuth` | `int(11)` | `integer` | ano | — | — |
| `port_mode` | `int(11)` | `integer` | ano | — | — |
| `comment` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: 53 smazání za 42 dní; kaskáduje do `ifaces_vlans`, `ifaces_relationships` a `ip_addresses` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `ifaces_relationships`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `parent_iface_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `iface_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `ifaces_vlans`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `iface_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `vlan_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tagged` | `tinyint(1)` | `boolean` | ano | — | drží jen 0 a 1 |
| `port_vlan` | `tinyint(1)` | `boolean` | ano | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `invoice_items`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `invoice_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `code` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `quantity` | `double` | `numeric(12, 3)` | ne | — | nejsou to peníze, ale `double` jim nesvědčí — tři desetinná místa unesou metry kabelu i čtvrthodiny a částka spočítaná jako množství krát cena zůstane přesná |
| `author_fee` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `contractual_increase` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `service` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `price` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `vat` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `invoices`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `sequence_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `partner_company` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `partner_name` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `partner_street` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `partner_street_number` | `varchar(50)` | `varchar(50)` | ano | — | — |
| `partner_town` | `varchar(50)` | `varchar(50)` | ano | — | — |
| `partner_zip_code` | `varchar(10)` | `varchar(10)` | ano | — | — |
| `partner_country` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `organization_identifier` | `varchar(20)` | `varchar(20)` | ano | — | — |
| `vat_organization_identifier` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `phone_number` | `varchar(15)` | `varchar(15)` | ano | — | — |
| `email` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `invoice_nr` | `double` | `bigint` | ne | — | číslo faktury a objednávky se řadí číselně a generuje posloupností; `double` u nich nad 2^53 ztrácí přesnost |
| `invoice_type` | `tinyint(1)` | `smallint` | ne | — | vydaná (0), nebo přijatá (1) faktura (`Invoice_Model`); není to pravda/nepravda a stejné rozhodnutí padlo i ve formuláři staré verze |
| `account_nr` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `var_sym` | `double` | `text` | ne | — | variabilní i konstantní symbol může mít úvodní nuly, stejně jako `variable_symbols.variable_symbol` |
| `con_sym` | `double` | `text` | ano | — | variabilní i konstantní symbol může mít úvodní nuly, stejně jako `variable_symbols.variable_symbol` |
| `date_inv` | `date` | `date` | ne | — | — |
| `date_due` | `date` | `date` | ne | — | — |
| `date_vat` | `date` | `date` | ne | — | — |
| `vat` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `order_nr` | `double` | `bigint` | ano | — | číslo faktury a objednávky se řadí číselně a generuje posloupností; `double` u nich nad 2^53 ztrácí přesnost |
| `currency` | `varchar(3)` | `varchar(3)` | ne | — | — |
| `note` | `varchar(240)` | `varchar(240)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `ip_addresses`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `iface_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `subnet_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `speed_group_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `speed_class_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ip_address` | `varchar(15)` | `inet` | ano | — | adresa jako `inet` je indexovatelná, nejde do ní uložit nesmysl a dotaz „která adresa patří do subnetu“ je operátor `<<=` |
| `dhcp` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `gateway` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `service` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `dns` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `job_report_materials`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `material_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `job_report_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `added_by_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `last_edit_by_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `text` | `text` | ano | — | — |
| `quantity` | `float` | `numeric(12, 3)` | ano | — | nejsou to peníze, ale `double` jim nesvědčí — tři desetinná místa unesou metry kabelu i čtvrthodiny a částka spočítaná jako množství krát cena zůstane přesná |
| `units` | `varchar(10)` | `varchar(10)` | ano | — | — |
| `ean` | `varchar(70)` | `varchar(70)` | ano | — | — |
| `serial_number` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `part_number` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `unit_price` | `float` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `create_date` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `job_reports`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ticket_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `added_by_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `transfer_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `approval_template_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `description` | `text` | `text` | ne | — | — |
| `type` | `char(7)` | `char(7)` | ano | — | — |
| `state` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `price_per_hour` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `price_per_km` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `concept` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `payment_type` | `tinyint(4)` | `smallint` | ne | — | kredit (0), hotovost (1), jinak (2) (`Job_report_Model::PAYMENT_OTHER`); ve snímku je jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `jobs`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `job_report_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ticket_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `previous_rejected_work_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `added_by_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `approval_template_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `description` | `mediumtext` | `text` | ano | — | — |
| `suggest_amount` | `int(11)` | `integer` | ano | — | — |
| `date` | `date` | `date` | ano | — | `0000-00-00` v 25 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `create_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `hours` | `float` | `numeric(12, 3)` | ano | — | nejsou to peníze, ale `double` jim nesvědčí — tři desetinná místa unesou metry kabelu i čtvrthodiny a částka spočítaná jako množství krát cena zůstane přesná |
| `km` | `int(11)` | `integer` | ano | — | — |
| `state` | `tinyint(1)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `transfer_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comments_thread_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `key_borrowings`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `key_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `note` | `text` | `text` | ne | — | — |
| `borrow_datetime` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `return_datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `keys`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `citext` | ano | `cs-CZ-x-icu` | porovnání se pod `utf8_czech_ci` nedívalo na velikost písmen a nová verze to má dělat taky; preflight ověřil, že sloučení nezpůsobí kolizi (`users.login` 5151 hodnot, `contacts.value` 5351, `keys.name` 146, `api_accounts.username` 18 — nikde žádnou) |
| `sequence_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `address_point_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `sequence_number` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `note` | `text` | `text` | ano | — | — |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `datetime` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `links`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `medium` | `int(11)` | `integer` | ne | — | — |
| `bitrate` | `bigint(20)` | `bigint` | ano | — | — |
| `duplex` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `wireless_ssid` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `wireless_norm` | `int(11)` | `integer` | ano | — | — |
| `wireless_frequency` | `int(11)` | `integer` | ano | — | — |
| `wireless_channel` | `int(11)` | `integer` | ano | — | — |
| `wireless_channel_width` | `int(11)` | `integer` | ano | — | — |
| `wireless_polarization` | `int(11)` | `integer` | ano | — | — |
| `comment` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `gps` | `linestring` | `geometry(LineString, 4326)` | ano | — | trasa spoje |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `local_subnets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `network_address` | `varchar(15)` | `cidr` | ano | — | `cidr` nese síť i prefix v jednom sloupci, takže dotaz „která adresa patří do subnetu“ je operátor `>>=`; prefix převod spočítá z masky deterministicky a masku si UI dopočítá přes `masklen()` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `log_queues`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `smallint(6)` | `smallint` | ne | — | — |
| `state` | `smallint(6)` | `smallint` | ne | — | — |
| `created_at` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `closed_by_user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `closed_at` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `description` | `text` | `text` | ne | — | — |
| `exception_backtrace` | `text` | `text` | ano | — | — |
| `comments_thread_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `login_logs`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `time` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `IP_address` | `varchar(15)` | `inet` | ano | — | adresa jako `inet` je indexovatelná, nejde do ní uložit nesmysl a dotaz „která adresa patří do subnetu“ je operátor `<<=`; adresu, kterou nikdo nezná, nese NULL — 1 587 záznamů má IPv6 uříznutou starým `varchar(15)` a celá se z ní sestavit nedá; přihlášení se kvůli své adrese nemaže. Jedna uříznutá hodnota (`2a09:bac0:114::`, 1 řádek) se trefila do `::`, takže jako adresa platná je a převede se — ukazuje ale na kratší prefix, než odkud se někdo přihlásil |

## `mail_messages`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `from_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `to_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `subject` | `varchar(150)` | `varchar(150)` | ne | — | — |
| `body` | `text` | `text` | ne | — | — |
| `time` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `readed` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `from_deleted` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `to_deleted` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `materials`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | `cs-CZ-x-icu` | — |
| `default_units` | `varchar(10)` | `varchar(10)` | ne | — | — |
| `ean` | `varchar(70)` | `varchar(70)` | ano | — | — |
| `serial_number` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `part_number` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `default_unit_price` | `float` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `is_default` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `members`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `sequence_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `sequence_number` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `registration` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `name` | `varchar(100)` | `varchar(100)` | ne | `cs-CZ-x-icu` | — |
| `address_point_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `external_type` | `tinyint(4)` | `smallint` | ano | — | tabulka je prázdná, rozsah hodnot se nedá změřit |
| `organization_identifier` | `varchar(20)` | `varchar(20)` | ano | — | — |
| `vat_organization_identifier` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `entrance_fee` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `debt_payment_rate` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `entrance_fee_left` | `double` | `numeric(14, 2)` | ano | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `entrance_fee_date` | `date` | `date` | ano | — | — |
| `entrance_date` | `date` | `date` | ano | — | — |
| `entrance_form_received` | `date` | `date` | ano | — | — |
| `entrance_form_accepted` | `date` | `date` | ano | — | — |
| `leaving_date` | `date` | `date` | ano | — | `0000-00-00` v 3486 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `applicant_registration_datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `applicant_connected_from` | `date` | `date` | ano | — | — |
| `locked` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `comment` | `varchar(250)` | `varchar(250)` | ano | — | — |
| `notification_by_redirection` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `notification_by_email` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `notification_by_sms` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: smazání kaskáduje do 14 tabulek včetně `users` a `invoices` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `members_domiciles`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `address_point_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `members_fees`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `fee_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `activation_date` | `date` | `date` | ne | — | — |
| `deactivation_date` | `date` | `date` | ano | — | — |
| `priority` | `int(11)` | `integer` | ne | — | — |
| `comment` | `text` | `text` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `members_whitelists`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `permanent` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `since` | `date` | `date` | ano | — | `0000-00-00` v 3958 řádcích se převádí na NULL, takže sloupec musí NULL připouštět |
| `until` | `date` | `date` | ne | — | — |
| `comment` | `text` | `text` | ano | — | — |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `membership_interrupts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `members_fee_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `end_after_interrupt_end` | `smallint(6)` | `smallint` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `membership_transfers`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `from_member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `to_member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `messages`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `text` | `text` | `text` | ano | — | — |
| `email_text` | `text` | `text` | ano | — | — |
| `sms_text` | `varchar(760)` | `varchar(760)` | ano | — | — |
| `type` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `self_cancel` | `tinyint(4)` | `smallint` | ano | — | vypnuto (0), člen (1), adresa (2) (`Message_Model::SELF_CANCEL_IP`); ve snímku je jen 0 a 1 |
| `ignore_whitelist` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `messages_automatical_activations`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `message_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `smallint(6)` | `smallint` | ne | — | — |
| `attribute` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `redirection_enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `email_enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `sms_enabled` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `send_activation_to_email` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `messages_ip_addresses`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `message_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ip_address_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `text` | `text` | ano | — | — |
| `datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `monitor_hosts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `device_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `state` | `tinyint(1)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `state_changed` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `state_changed_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `last_attempt_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb; `0000-00-00` v jednom řádku se převádí na NULL, takže sloupec musí NULL připouštět |
| `last_notification_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `private_users_contacts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `contact_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `description` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `requests`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `approval_template_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `smallint(6)` | `smallint` | ne | — | — |
| `description` | `mediumtext` | `text` | ano | — | — |
| `suggest_amount` | `int(11)` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `date` | `date` | `date` | ne | — | — |
| `state` | `tinyint(1)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `comments_thread_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `sequences`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `prefix` | `varchar(20)` | `varchar(20)` | ne | — | — |
| `starting_value` | `int(11)` | `integer` | ne | — | — |
| `num_length` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `active` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `type` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `sms_messages`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `sms_message_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `stamp` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `send_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `text` | `varchar(800)` | `varchar(800)` | ne | — | — |
| `sender` | `varchar(14)` | `varchar(14)` | ne | — | — |
| `receiver` | `varchar(14)` | `varchar(14)` | ne | — | — |
| `driver` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `type` | `tinyint(4)` | `smallint` | ne | — | přijatá (0), nebo odeslaná (1) zpráva (`Sms_message_Model`); směr, ne příznak |
| `state` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `message` | `varchar(100)` | `varchar(100)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `speed_classes`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `d_ceil` | `bigint(11)` | `bigint` | ne | — | — |
| `d_rate` | `bigint(11)` | `bigint` | ne | — | — |
| `u_ceil` | `bigint(11)` | `bigint` | ne | — | — |
| `u_rate` | `bigint(11)` | `bigint` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `speed_groups`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `speed_group_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(255)` | `varchar(255)` | ne | — | — |
| `d_ceil` | `bigint(11)` | `bigint` | ne | — | — |
| `u_ceil` | `bigint(11)` | `bigint` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `streets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `town_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `street` | `varchar(30)` | `varchar(30)` | ne | `cs-CZ-x-icu` | — |
| `gps` | `polygon` | `geometry(Polygon, 4326)` | ano | — | hranice ulice a obce |

## `subnets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `speed_group_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `regular_member_speed_class_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `applicant_speed_class_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `OSPF_area_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `network_address` | `varchar(15)` | `cidr` | ano | — | `cidr` nese síť i prefix v jednom sloupci, takže dotaz „která adresa patří do subnetu“ je operátor `>>=`; prefix převod spočítá z masky deterministicky a masku si UI dopočítá přes `masklen()` |
| `redirect` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `dhcp` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `dhcp_expired` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `dns` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: 60 smazání za 42 dní; kaskáduje do pěti tabulek |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `subnets_owners`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `subnet_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `redirect` | `tinyint(4)` | `boolean` | ne | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `remote_identifier` | `varchar(50)` | `varchar(50)` | ano | — | — |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `address_point_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `email_queue_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `int(11)` | `integer` | ne | — | — |
| `title` | `varchar(40)` | `varchar(40)` | ano | — | — |
| `name` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `email` | `varchar(100)` | `varchar(100)` | ne | — | — |
| `phone` | `varchar(20)` | `varchar(20)` | ano | — | — |
| `comment` | `text` | `text` | ne | — | — |
| `duration` | `varchar(10)` | `varchar(10)` | ano | — | — |
| `state` | `int(11)` | `integer` | ne | — | — |
| `priority` | `int(11)` | `integer` | ne | — | — |
| `planned_date_start` | `date` | `date` | ano | — | — |
| `planned_date_end` | `date` | `date` | ano | — | — |
| `agreed_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `done_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `auto_close_date` | `date` | `date` | ano | — | — |
| `create_date` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: kaskáduje do `tickets_comments`, `tickets_changes`, `tickets_files` a `tickets_users` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_changes`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ticket_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `create_date` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_changes_details`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tickets_change_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `attribute` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `old_value` | `text` | `text` | ne | — | — |
| `new_value` | `text` | `text` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_comments`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ticket_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `comment` | `text` | `text` | ne | — | — |
| `create_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_files`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `ticket_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `file_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_reminders`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `ticket_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `minutes` | `int(11)` | `integer` | ano | — | — |
| `hours` | `int(11)` | `integer` | ano | — | — |
| `days` | `int(11)` | `integer` | ano | — | — |
| `state` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `self_created` | `tinyint(4)` | `boolean` | ano | — | drží jen 0 a 1 |
| `create_date` | `datetime` | `timestamptz` | ne | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `update_date` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `tickets_users`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `ticket_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; patří do primárního klíče, který baseline doplňuje, a ten NULL nepřipouští |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `towns`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `zip_code` | `varchar(10)` | `varchar(10)` | ne | — | — |
| `town` | `varchar(50)` | `varchar(50)` | ne | `cs-CZ-x-icu` | — |
| `quarter` | `varchar(50)` | `varchar(50)` | ano | `cs-CZ-x-icu` | — |
| `gps` | `polygon` | `geometry(Polygon, 4326)` | ano | — | hranice ulice a obce |

## `transfers`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `origin_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `destination_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `previous_transfer_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `tinyint(4)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `creation_datetime` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `text` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `amount` | `double` | `numeric(14, 2)` | ne | — | peníze v `double` se nesčítají přesně; preflight našel 45 řádků, které se při převodu zaokrouhlí na haléře, a shoda financí na haléř je podmínka platnosti převodu |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `translations`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `original_term` | `varchar(254)` | `varchar(254)` | ne | — | — |
| `translated_term` | `varchar(254)` | `varchar(254)` | ne | — | — |
| `lang` | `varchar(50)` | `varchar(50)` | ne | — | — |

## `user_favourite_pages`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(30)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `title` | `varchar(50)` | `varchar(255)` | ne | — | dnes `varchar(50)`, do kterých stará verze krátí `substr()`, tedy po bajtech — řez uprostřed české litery udělá neplatné UTF-8 a odpověď nejde zakódovat (ověřeno na 49 znacích a `č`) |
| `page` | `varchar(255)` | `text` | ne | — | adresa oblíbené stránky nese i query: grid s jedním filtrem se přes 255 znaků dostane běžně (DHCP výpůjčky mají 311), MySQL ji s prázdným `sql_mode` uloží useknutou uprostřed query a Postgres nemá důvod ji omezovat vůbec |
| `default_page` | `tinyint(1)` | `boolean` | ano | — | drží jen 0 a 1 |
| `tenant_id` | `—` | `bigint` | ano | — | tenant, pod jehož adresou stránka leží; bez tenanta je to stránka pohledu „Vše“. Cesta se ukládá bez tenanta, změna slugu ji nerozbije; tenant, pod jehož adresou stránka leží; bez tenanta je to stránka pohledu „Vše“. Cesta se ukládá bez tenanta, změna slugu ji nerozbije |

## `users`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `member_id` | `int(11)` | `bigint` | ano | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int`; správce instalace nemusí patřit žádnému subjektu: uživatelé jsou společní všem tenantům, subjekt patří jednomu (domovský tenant) |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(30)` | `varchar(30)` | ano | `cs-CZ-x-icu` | — |
| `middle_name` | `varchar(30)` | `varchar(30)` | ano | `cs-CZ-x-icu` | — |
| `surname` | `varchar(60)` | `varchar(60)` | ano | `cs-CZ-x-icu` | — |
| `pre_title` | `varchar(40)` | `varchar(40)` | ano | — | — |
| `post_title` | `varchar(30)` | `varchar(30)` | ano | — | — |
| `birthday` | `date` | `date` | ano | — | — |
| `login` | `varchar(50)` | `citext` | ano | — | porovnání se pod `utf8_czech_ci` nedívalo na velikost písmen a nová verze to má dělat taky; preflight ověřil, že sloučení nezpůsobí kolizi (`users.login` 5151 hodnot, `contacts.value` 5351, `keys.name` 146, `api_accounts.username` 18 — nikde žádnou) |
| `password` | `varchar(50)` | `varchar(255)` | ano | — | dnes `varchar(50)` a nejdelší uložený hash má 40 znaků; bcrypt má 60 a argon2id přes 90, takže by se do sloupce nevešly a přihlášení by se tiše rozbilo při prvním přenastavení hesla |
| `password_request` | `varchar(10)` | `varchar(10)` | ano | — | — |
| `password_is_onetime` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `type` | `tinyint(4)` | `smallint` | ne | — | nese stav, ne pravdivostní hodnotu |
| `comment` | `varchar(250)` | `varchar(250)` | ano | — | — |
| `application_password` | `varchar(50)` | `varchar(50)` | ne | — | — |
| `settings` | `text` | `jsonb` | ne | — | dotazovatelné a indexovatelné; preflight ověřil, že sloupce nemají vadu |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: smazání kaskáduje do 20 tabulek včetně `jobs`, `job_reports`, `sms_messages` a `mail_messages`, tedy do historie práce |

## `users_contacts`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `user_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `contact_id` | `int(10)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `mail_redirection` | `tinyint(1)` | `boolean` | ne | — | drží jen 0 a 1 |
| `comment` | `varchar(255)` | `varchar(255)` | ano | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `users_keys`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `key` | `text` | `text` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `variable_symbols`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `account_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `variable_symbol` | `varchar(10)` | `text` | ne | — | 15 symbolů má úvodní nulu a tři nejsou číselné, takže číselný typ data ztrácí |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `vlans`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `name` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `tag_802_1q` | `int(11)` | `integer` | ano | — | — |
| `comment` | `varchar(254)` | `varchar(254)` | ano | — | — |
| `deleted_at` | `—` | `timestamptz` | ano | — | měkké mazání: kaskáduje do `ifaces_vlans`; archivace je nechá, takže obnova vrátí VLAN na porty. Tag uvolní částečný index (F4.14) |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `votes`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `user_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `type` | `int(11)` | `integer` | ne | — | — |
| `fk_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `aro_group_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `priority` | `int(11)` | `integer` | ne | — | — |
| `vote` | `tinyint(1)` | `smallint` | ano | — | nese stav, ne pravdivostní hodnotu |
| `time` | `datetime` | `timestamptz` | ano | — | aplikace dnes počítá s Europe/Prague natvrdo; letní čas přestane být zdrojem chyb |
| `comment` | `mediumtext` | `text` | ne | — | — |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

## `watchers`

| sloupec | dnes | nově | null | řazení | proč |
| --- | --- | --- | --- | --- | --- |
| `id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `aro_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `aro_type` | `int(11)` | `integer` | ne | — | — |
| `type` | `int(11)` | `integer` | ne | — | — |
| `fk_id` | `int(11)` | `bigint` | ne | — | identifikátory jdou na `bigint`, aby se u rostoucích tabulek (`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil strop `int` |
| `tenant_id` | `—` | `bigint` | ne | — | tenant, kterému řádek patří |

