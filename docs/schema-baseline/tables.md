# Tabulky (F1.2)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem `python3 docs/schema-baseline/build.py`.

Verdikt na každou tabulku staré databáze. Baseline staví jen tabulky `port`. `Převést a zahodit` znamená, že data z tabulky někam přejdou (oprávnění do spatie, `filter_queries` do `grid_views`, `config` do settings), ale tabulka sama v novém schématu nevzniká — čte ji `freenetis:legacy:*` ze staré MySQL.

| tabulka | řádků | PK | FK | verdikt | proč | zdroj |
| --- | ---: | --- | ---: | --- | --- | --- |
| `sessions` | 0 | `session_id` | 0 | **nahrazuje framework** | sessions si vede Laravel vlastní tabulkou | kapitola 5.4 |
| `account_attributes` | 195 | `id` | 0 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `accounts` | 5055 | `id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `accounts_bank_accounts` | 20 | `account_id`, `bank_account_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `address_points` | 4554 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `address_points_contacts` | 10 | `address_point_id`, `contact_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `address_points_files` | 1212 | `address_point_id`, `file_id` *(doplněn)* | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `allowed_subnets` | 5633 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `allowed_subnets_counts` | 4957 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `api_account_logs` | 6667105 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `api_accounts` | 18 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `approval_template_items` | 2 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `approval_templates` | 12 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `approval_types` | 2 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `bank_accounts` | 5460 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `bank_accounts_automatical_downloads` | 2 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `bank_statements` | 4641 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `bank_transfers` | 60882 | `id` | 5 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `clouds` | 113 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `clouds_subnets` | 1884 | `cloud_id`, `subnet_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `clouds_users` | 25 | `cloud_id`, `user_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `comments` | 904 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `comments_threads` | 725 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `connection_requests` | 678 | `id` | 9 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `contacts` | 11669 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `contacts_countries` | 6078 | `contact_id`, `country_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `countries` | 234 | `id` | 0 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `device_active_links` | 16 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `device_active_links_map` | 16043 | `device_active_link_id`, `device_id`, `type` *(doplněn)* | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `device_admins` | 1967 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `device_engineers` | 6021 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `device_templates` | 219 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `devices` | 6049 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `dhcp_leases` | 0 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `dns_records` | 0 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `dns_zones` | 0 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `dns_zones_map` | 0 | `dns_zone_id`, `ip_address_id` *(doplněn)* | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `email_queues` | 2654220 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `enum_type_names` | 16 | `id` | 0 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `enum_types` | 118 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `fees` | 32 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `file_categories` | 6 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `files` | 2887 | `id` | 5 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `ifaces` | 26817 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `ifaces_relationships` | 2812 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `ifaces_vlans` | 4166 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `invoice_items` | 1 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `invoices` | 1 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `ip_addresses` | 11336 | `id` | 6 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `job_report_materials` | 1700 | `id` | 5 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `job_reports` | 1457 | `id` | 6 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `jobs` | 9078 | `id` | 9 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `key_borrowings` | 483 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `keys` | 146 | `id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `links` | 4347 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `local_subnets` | 1593 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `log_queues` | 2536 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `login_logs` | 80019 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `mail_messages` | 194375 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `materials` | 456 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `members` | 5017 | `id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `members_domiciles` | 967 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `members_fees` | 5256 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `members_whitelists` | 5400 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `membership_interrupts` | 965 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `membership_transfers` | 145 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `messages` | 64 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `messages_automatical_activations` | 7 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `messages_ip_addresses` | 94 | `message_id`, `ip_address_id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `monitor_hosts` | 1209 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `private_users_contacts` | 559 | `id` | 3 | **port** | `db_upgrades` ji zakládá od `1.0.0~rc1`, takže ji mají i jiné instalace, a portovaný `contacts.php` ji čte. Zahazuje se jen její editor `private_phone_contacts.php` (8.2) | rozhodnuto 2026-10-20 |
| `requests` | 59 | `id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `sequences` | 4 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `sms_messages` | 34497 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `speed_classes` | 25 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `speed_groups` | 263 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `streets` | 480 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `subnets` | 667 | `id` | 4 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `subnets_owners` | 96 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets` | 5184 | `id` | 5 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_changes` | 8862 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_changes_details` | 19146 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_comments` | 4764 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_files` | 412 | `ticket_id`, `file_id` *(doplněn)* | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_reminders` | 224 | `id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `tickets_users` | 15023 | `ticket_id`, `user_id` *(doplněn)* | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `towns` | 257 | `id` | 0 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `transfers` | 573384 | `id` | 6 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `translations` | 56 | `id` | 0 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `user_favourite_pages` | 76 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `users` | 5162 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `users_contacts` | 10900 | `user_id`, `contact_id` | 3 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `users_keys` | 35 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `variable_symbols` | 5476 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `vlans` | 827 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `votes` | 12128 | `id` | 2 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `watchers` | 22770 | `id` | 1 | **port** | doména, která se portuje bez výhrad | kapitola 8 (8.1) |
| `acl` | 52 | `id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `aco` | 8 | `id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `aco_map` | 144 | `acl_id`, `value` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `aro_groups` | 24 | `id`, `value` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `aro_groups_map` | 63 | `acl_id`, `group_id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `axo` | 158 | `id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `axo_map` | 652 | `acl_id`, `section_value`, `value` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `axo_sections` | 34 | `id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `config` | 189 | `name` | 0 | **převést a zahodit** | 203 klíčů přechází do typované settings tabulky; klíče zrušených modulů se nepřevádějí a sms_* se zahazují | kapitola 5.8, kapitola 12 |
| `file_categories_permissions` | 6 | `id` | 0 | **převést a zahodit** | práva k souborům přecházejí na globální oprávnění `files.view/edit/delete` a odvození od záznamu, ke kterému soubor patří; obě tabulky visí na `aro_group_id`, které po převodu nikam nevede | N5, F2b.4 |
| `files_permissions` | 0 | `id` | 0 | **převést a zahodit** | práva k souborům přecházejí na globální oprávnění `files.view/edit/delete` a odvození od záznamu, ke kterému soubor patří; obě tabulky visí na `aro_group_id`, které po převodu nikam nevede | N5, F2b.4 |
| `filter_queries` | 66 | `id` | 0 | **převést a zahodit** | uložené dotazy nahrazuje grid_views; data se jednorázově převedou | kapitola 5.2.4, kapitola 8 (8.1) |
| `groups_aro_map` | 9457 | `group_id`, `aro_id` | 0 | **převést a zahodit** | oprávnění přecházejí na spatie/laravel-permission a Policies; staré tabulky se po převodu ruší | kapitola 5.5, F2b.4 |
| `logs` | 132838 | **chybí** | 0 | **převést a zahodit** | záznam akcí přechází do auditního záznamu `activity_log` (spatie/laravel-activitylog); převod nese tabulku, záznam, akci, nové hodnoty bez tajných polí a autora, tabulka `logs` se ruší | rozhodnuto 2026-12-21 (F4.17) |
| `api_account_devices` | 67 | `id` | 0 | **zahodit** | modul mobile_app se ruší spolu se starou mobilní aplikací | kapitola 8 (8.2) |
| `bth` | 29 | `id` | 0 | **zahodit** | `db_upgrades` je nezakládá a v aplikaci na ně nesahá žádný kód — jsou to lokální tabulky téhle instalace, ne oficiální schéma. `bth` čte jen pohled `bth_lidi`, který zaniká s ostatními pohledy (D1) | rozhodnuto 2026-10-20 |
| `cash` | 0 | `id` | 0 | **zahodit** | `db_upgrades` ji zakládá od `1.0.0~rc1`, ale nemá model a žádný dotaz na ni nesahá — jediný výskyt v kódu je překlad „Pokladna“, takže do ní tímhle kódem nikdy nezapsala žádná instance | rozhodnuto 2026-10-20 |
| `invoice_templates` | 6 | `id` | 0 | **zahodit** | šablony faktur se ruší, faktury na ně nemají vazbu | kapitola 8 (8.2) |
| `ip_addresses_traffics` | 8920 | `ip_address` | 0 | **zahodit** | má model i controller `traffic.php`, je to tedy modul ulogd/traffic, který se ruší spolu s `members_traffics_*` | kapitola 8 (8.2) |
| `iptv` | 474 | **chybí** | 0 | **zahodit** | `db_upgrades` je nezakládá a v aplikaci na ně nesahá žádný kód — jsou to lokální tabulky téhle instalace, ne oficiální schéma. `bth` čte jen pohled `bth_lidi`, který zaniká s ostatními pohledy (D1) | rozhodnuto 2026-10-20 |
| `members_traffics_daily` | 103109 | `member_id`, `date` | 0 | **zahodit** | modul ulogd/traffic se ruší; data se nepřenášejí, nabídne se export. S nimi mizí ruční partitioning dvou tabulek | kapitola 8 (8.2) |
| `members_traffics_monthly` | 483380 | `member_id`, `date` | 0 | **zahodit** | modul ulogd/traffic se ruší; data se nepřenášejí, nabídne se export. S nimi mizí ruční partitioning dvou tabulek | kapitola 8 (8.2) |
| `members_traffics_yearly` | 53605 | `member_id`, `date` | 0 | **zahodit** | modul ulogd/traffic se ruší; data se nepřenášejí, nabídne se export. S nimi mizí ruční partitioning dvou tabulek | kapitola 8 (8.2) |
| `phone_calls` | 33772 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_connections` | 1808 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_fixed_calls` | 1611 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_invoice_users` | 610 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_invoices` | 46 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_operator_prefixes` | 46 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_operators` | 5 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_pays` | 100 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_roaming_sms_messages` | 425 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_sms_messages` | 21025 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `phone_vpn_calls` | 21165 | `id` | 0 | **zahodit** | modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně nevede a transfery z nich zůstávají jako účetní historie | kapitola 8 (8.2) |
| `ulog2_ct` | 0 | **chybí** | 0 | **zahodit** | tabulka ulogd, prázdná a na MyISAM | kapitola 8 (8.2) |
| `users_old` | 2859 | `id` | 0 | **zahodit** | `db_upgrades` je nezakládá a v aplikaci na ně nesahá žádný kód — jsou to lokální tabulky téhle instalace, ne oficiální schéma. `bth` čte jen pohled `bth_lidi`, který zaniká s ostatními pohledy (D1) | rozhodnuto 2026-10-20 |
