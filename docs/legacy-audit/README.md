# Audit staré verze (F0.2)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem:

```bash
python3 docs/legacy-audit/audit.py
```

Verdikt na každý soubor staré verze. Není to návrh, co zahodit: rozhodnutí
padla v kapitole 8 plánu přepisu (2026-09-30 a 2026-10-02) a tenhle audit je
jen promítá na strom souborů, aby bylo vidět, čeho se týkají a co zbylo
nepokryté. Každý řádek proto nese **zdroj** — kapitolu, kde se to rozhodlo.
Verdikt bez zdroje je domněnka.

**Nic se tím nemaže ani neoznačuje.** Odstranění nastane tím, že se soubor
neportuje; stará verze zůstává beze změny, dokud běží.

| verdikt | co znamená |
| --- | --- |
| **port** | portuje se do nové verze |
| **podmíněně** | portuje se, ale s podmínkou, kterou musí někdo posoudit |
| **přepsat** | nová implementace, ne port |
| **zahodit** | rozhodnuto, že se neportuje |
| **zaniká** | mizí samo přechodem na Laravel (framework, views, most na frontend) |
| **?** | kapitola 8 to nepokrývá |

## Souhrn

| verdikt | souborů | řádků |
| --- | ---: | ---: |
| **?** | 8 | 12226 |
| **podmíněně** | 9 | 5874 |
| **přepsat** | 2 | 764 |
| **zahodit** | 82 | 26735 |
| **zaniká** | 152 | 59082 |
| **port** | 254 | 135795 |

Rozpad po oblastech: [controllers](controllers.md) ·
[controllers/api_endpoints](controllers-api_endpoints.md) ·
[models](models.md) · [libraries](libraries.md) · [helpers](helpers.md) ·
[services](services.md). Strojově čitelná podoba je v `audit.json`.

U controllerů nese každý řádek i **pokrytí akcí** z měření
`frontend/scripts/coverage/measure.py`, takže je vidět, kolik akcí daného
controlleru nový frontend obsluhuje.

## Čeká na rozhodnutí

Tohle kapitola 8 nepokrývá. Je to krátký seznam a stojí za to ho zavřít dřív,
než začne port — u každé položky jinak rozhodne ten, kdo ji bude zrovna psát.

| soubor | řádků | co je potřeba rozhodnout |
| --- | ---: | --- |
| `application/vendors/proj4php/` | 10177 | souřadnice pro RÚIAN - ověřit náhradu |
| `application/libraries/Filter_form.php` | 1030 | patří zřejmě do app/Ui vedle Forge a Grid (5.2.4 ho nahrazuje grid_views) |
| `application/models/preprocessor.php` | 476 | agregátor dotazů kvůli paměti, volají ho 3 místa; v Eloquentu nejspíš zbytečný |
| `application/libraries/Path.php` | 134 | volá ho 45 souborů; s novým routingem zřejmě zaniká, ale je to práce navíc |
| `application/libraries/Menu_builder.php` | 133 | menu je dnes metadata odpovědi; kam patří v nové verzi, kapitola 8 neříká |
| `application/libraries/Filter.php` | 124 | patří zřejmě do app/Ui vedle Forge a Grid |
| `application/libraries/Selector.php` | 107 | patří zřejmě do app/Ui vedle Forge a Grid |
| `application/libraries/Headline.php` | 45 | patří zřejmě do app/Ui vedle Forge a Grid |

## Posuzováno jako celek

Balík nebo složka se stejným verdiktem je jedno rozhodnutí, ne sto.

| oblast | souborů | řádků | verdikt | proč |
| --- | ---: | ---: | --- | --- |
| `application/views/js/` | 67 | 12438 | **zaniká** | backend přestává posílat HTML |
| `application/views/ticket_system/` | 5 | 2090 | **zaniká** | backend přestává posílat HTML |
| `application/views/work_reports/` | 7 | 1273 | **zaniká** | backend přestává posílat HTML |
| `application/views/devices/` | 8 | 703 | **zaniká** | backend přestává posílat HTML |
| `application/views/export/` | 3 | 606 | **zaniká** | backend přestává posílat HTML |
| `application/views/users/` | 4 | 514 | **zaniká** | backend přestává posílat HTML |
| `application/views/members/` | 3 | 455 | **zaniká** | backend přestává posílat HTML |
| `application/views/phone_invoices/` | 6 | 421 | **zaniká** | backend přestává posílat HTML |
| `application/views/transfers/` | 3 | 379 | **zaniká** | backend přestává posílat HTML |
| `application/views/device_export_templates/` | 8 | 355 | **zaniká** | backend přestává posílat HTML |
| `application/views/eon/` | 1 | 353 | **zaniká** | backend přestává posílat HTML |
| `application/views/filter_form_template.php/` | 1 | 306 | **zaniká** | backend přestává posílat HTML |
| `application/views/main.php/` | 1 | 300 | **zaniká** | backend přestává posílat HTML |
| `application/views/grid_template.php/` | 1 | 291 | **zaniká** | backend přestává posílat HTML |
| `application/views/email/` | 3 | 281 | **zaniká** | backend přestává posílat HTML |
| `application/views/ifaces/` | 3 | 240 | **zaniká** | backend přestává posílat HTML |
| `application/views/invoices/` | 3 | 215 | **zaniká** | backend přestává posílat HTML |
| `application/views/address_points/` | 2 | 215 | **zaniká** | backend přestává posílat HTML |
| `application/views/dns/` | 1 | 191 | **zaniká** | backend přestává posílat HTML |
| `application/views/subnets/` | 2 | 190 | **zaniká** | backend přestává posílat HTML |
| `application/views/forge_template.php/` | 1 | 175 | **zaniká** | backend přestává posílat HTML |
| `application/views/office/` | 2 | 159 | **zaniká** | backend přestává posílat HTML |
| `application/views/keys/` | 2 | 151 | **zaniká** | backend přestává posílat HTML |
| `application/views/login/` | 2 | 144 | **zaniká** | backend přestává posílat HTML |
| `application/views/files/` | 3 | 141 | **zaniká** | backend přestává posílat HTML |
| `application/views/file_categories/` | 4 | 133 | **zaniká** | backend přestává posílat HTML |
| `application/views/installation/` | 2 | 129 | **zaniká** | backend přestává posílat HTML |
| `application/views/device_templates/` | 2 | 121 | **zaniká** | backend přestává posílat HTML |
| `application/views/bank_transfers/` | 2 | 119 | **zaniká** | backend přestává posílat HTML |
| `application/views/access_rights/` | 3 | 115 | **zaniká** | backend přestává posílat HTML |
| `application/views/works/` | 3 | 112 | **zaniká** | backend přestává posílat HTML |
| `application/views/connection_requests/` | 1 | 110 | **zaniká** | backend přestává posílat HTML |
| `application/views/ip_addresses/` | 1 | 108 | **zaniká** | backend přestává posílat HTML |
| `application/views/traffic/` | 3 | 107 | **zaniká** | backend přestává posílat HTML |
| `application/views/unit_tester/` | 1 | 101 | **zaniká** | backend přestává posílat HTML |
| `application/views/registration/` | 2 | 93 | **zaniká** | backend přestává posílat HTML |
| `application/views/links/` | 1 | 86 | **zaniká** | backend přestává posílat HTML |
| `application/views/sms/` | 2 | 78 | **zaniká** | backend přestává posílat HTML |
| `application/views/stats/` | 3 | 77 | **zaniká** | backend přestává posílat HTML |
| `application/views/approval/` | 3 | 77 | **zaniká** | backend přestává posílat HTML |
| `application/views/requests/` | 2 | 75 | **zaniká** | backend přestává posílat HTML |
| `application/views/speed_groups/` | 2 | 74 | **zaniká** | backend přestává posílat HTML |
| `application/views/mail/` | 2 | 71 | **zaniká** | backend přestává posílat HTML |
| `application/views/dhcp_leases/` | 1 | 71 | **zaniká** | backend přestává posílat HTML |
| `application/views/api_accounts/` | 1 | 70 | **zaniká** | backend přestává posílat HTML |
| `application/views/forgotten_password/` | 1 | 65 | **zaniká** | backend přestává posílat HTML |
| `application/views/setup_config/` | 3 | 64 | **zaniká** | backend přestává posílat HTML |
| `application/views/contacts/` | 3 | 61 | **zaniká** | backend přestává posílat HTML |
| `application/views/email_templates/` | 1 | 60 | **zaniká** | backend přestává posílat HTML |
| `application/views/device_active_links/` | 2 | 57 | **zaniká** | backend přestává posílat HTML |
| `application/views/tools/` | 3 | 56 | **zaniká** | backend přestává posílat HTML |
| `application/views/log_queues/` | 1 | 55 | **zaniká** | backend přestává posílat HTML |
| `application/views/messages/` | 1 | 42 | **zaniká** | backend přestává posílat HTML |
| `application/views/main_statesbox.php/` | 1 | 40 | **zaniká** | backend přestává posílat HTML |
| `application/views/sequences/` | 1 | 38 | **zaniká** | backend přestává posílat HTML |
| `application/views/fees/` | 2 | 37 | **zaniká** | backend přestává posílat HTML |
| `application/views/show_all.php/` | 1 | 36 | **zaniká** | backend přestává posílat HTML |
| `application/views/towns/` | 1 | 34 | **zaniká** | backend přestává posílat HTML |
| `application/views/monitoring/` | 2 | 34 | **zaniká** | backend přestává posílat HTML |
| `application/views/vlans/` | 1 | 33 | **zaniká** | backend přestává posílat HTML |
| `application/views/settings/` | 1 | 29 | **zaniká** | backend přestává posílat HTML |
| `application/views/form.php/` | 1 | 28 | **zaniká** | backend přestává posílat HTML |
| `application/views/speed_classes/` | 1 | 23 | **zaniká** | backend přestává posílat HTML |
| `application/views/streets/` | 1 | 23 | **zaniká** | backend přestává posílat HTML |
| `application/views/languages/` | 1 | 20 | **zaniká** | backend přestává posílat HTML |
| `application/views/search/` | 2 | 20 | **zaniká** | backend přestává posílat HTML |
| `application/views/table_n_columns.php/` | 1 | 19 | **zaniká** | backend přestává posílat HTML |
| `application/views/menu.php/` | 1 | 17 | **zaniká** | backend přestává posílat HTML |
| `application/views/statesbox.php/` | 1 | 16 | **zaniká** | backend přestává posílat HTML |
| `application/views/clouds/` | 1 | 14 | **zaniká** | backend přestává posílat HTML |
| `application/views/bank_accounts/` | 1 | 11 | **zaniká** | backend přestává posílat HTML |
| `application/views/network_map/` | 1 | 10 | **zaniká** | backend přestává posílat HTML |
| `application/views/variable_symbols/` | 2 | 9 | **zaniká** | backend přestává posílat HTML |
| `application/views/allowed_subnets/` | 1 | 7 | **zaniká** | backend přestává posílat HTML |
| `application/views/table_2_columns.php/` | 1 | 6 | **zaniká** | backend přestává posílat HTML |
| `application/views/selector.php/` | 1 | 5 | **zaniká** | backend přestává posílat HTML |
| `application/views/table.php/` | 1 | 3 | **zaniká** | backend přestává posílat HTML |
| `application/views/template.php/` | 1 | 3 | **zaniká** | backend přestává posílat HTML |
| `application/vendors/proj4php/` | 92 | 10177 | **?** | souřadnice pro RÚIAN - ověřit náhradu |
| `application/vendors/phpax-rs/` | 12 | 1689 | **zaniká** | nahrazuje routing Laravelu |
| `application/vendors/php-http-auth-server/` | 6 | 516 | **zaniká** | nahrazuje Sanctum |
| `application/i18n/` | 1 | 3772 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 220 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 178 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 88 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 88 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 63 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 52 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 35 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 35 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 31 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 29 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 25 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 25 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 18 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/i18n/` | 1 | 17 | **port** | překlady zůstávají, nově přes Accept-Language |
| `application/config/` | 1 | 62 | **zaniká** | nahrazuje konfigurace Laravelu |
| `application/hooks/` | 1 | 91 | **zaniká** | jazyk přes Accept-Language |
| `application/hooks/` | 1 | 29 | **zaniká** | chyby řeší framework |
