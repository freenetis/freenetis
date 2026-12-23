# Katalog nastavení (F2.5)

**Generovaný soubor — needitovat ručně.** Vzniká příkazem:

```bash
python3 docs/settings/build.py
```

Stará verze drží nastavení v k/v tabulce `config`, kde je všechno text. Nová má typovanou třídu nad tabulkou (kapitola 5.5), takže každý klíč potřebuje typ, výchozí hodnotu a informaci, jestli je tajemství. Katalog je v `database/seeders/data/settings.php` — **158 klíčů**.

## Typ se nedá uhodnout z hodnoty

`'0'` v k/v tabulce může být vypnutý přepínač i nula. Autoritou je proto **formulář nastavení**, který u každého klíče říká, čím se vyplňuje; kde klíč ve formuláři není, rozhoduje výchozí hodnota v kódu.

| typ se ví z | klíčů |
| --- | ---: |
| formulář `controllers/settings.php` | 60 |
| `libraries/Settings.php` | 37 |
| výchozí odhad | 25 |
| registr modulů `controllers/settings.php:34` | 18 |
| kapitola 5.15, rozhodnuto 2026-10-21 | 9 |
| rozhodnuto 2026-12-22 (F4.20) | 5 |
| rozhodnuto 2026-12-21 (F4.17) | 1 |
| `models/aro_group.php:32`, F4.5 | 1 |
| kapitola 5.18, rozhodnuto 2026-10-20 | 1 |
| `models/aro_group.php:31`, F4.4 | 1 |

| typ | klíčů |
| --- | ---: |
| `string` | 87 |
| `bool` | 37 |
| `int` | 34 |

## Co o sobě zdroje nevědí

| | klíčů |
| --- | ---: |
| v produkční `config` | 186 |
| s výchozí hodnotou v kódu | 68 |
| ve formuláři nastavení | 177 |
| v produkci, ale bez výchozí hodnoty v kódu | 133 |
| v kódu, ale v produkci nenastavené | 15 |

Kdyby katalog vycházel jen z `Settings.php`, chyběly by dvě třetiny klíčů, které produkce doopravdy používá.

### Klíče, u kterých typ nikdo neříká (25)

Nejsou ve formuláři a nemají výchozí hodnotu v kódu — berou se jako `string`, dokud je někdo neportuje s doménou:

`address_point_url`, `allowed_subnets_update_state`, `connection_request_info`, `default_ticket_address_point`, `default_ticket_device`, `default_ticket_fast_add`, `default_ticket_member`, `logging_state`, `monitoring_notification_update_last`, `monitoring_state`, `qos_state`, `redirection_logo_url`, `redirection_state`, `registration_form_info`, `registration_info`, `registration_license`, `registration_logo`, `ticket_notification_technicians`, `ticket_technicians_autowatch`, `ticket_watching_add`, `ticket_watching_aro_group_id`, `ticket_watching_comments`, `ticket_watching_edit`, `ticket_watching_enabled`, `upgrade_midpoint_error`

## Připnuté klíče (5)

Klíče staré verze, které by zdroje výš neurčily nebo vynechaly; typ a výchozí hodnotu mají v `rules.py`. Zdroj: rozhodnuto 2026-12-22 (F4.20).

| klíč | typ | co drží | kde ve staré verzi |
| --- | --- | --- | --- |
| `default_member_type` | `int` | typ, který předvyplní formulář nového člena; 2 je řádný člen | `libraries/Settings.php:99` |
| `former_member_auto_device_remove_delay` | `int` | za kolik měsíců po odchodu se bývalému členovi smažou zařízení; 0 = hned | `libraries/Settings.php:142` |
| `office_enabled` | `string` | přepínač modulu, který přechází do klíčů; zůstává do portu klíčů, i když ho produkce nemá nastavený | `controllers/settings.php:88` |
| `registration_document` | `string` | klíč PDF na disku `files`, které se přikládá za stránky exportované přihlášky; soubor sám se převádí zvlášť | `controllers/members.php:4267` |
| `variable_symbol_checksum_generator_seed` | `int` | číslo, kterým generátor symbolů s kontrolním součtem posouvá pořadí; vznikne s prvním symbolem | `variable_key_generators/Checksum_Variable_Key_Generator.php:41` |

## Klíče, které stará verze nemá (13)

| klíč | typ | proč | zdroj |
| --- | --- | --- | --- |
| `activity_log_keep_days` | `int` | kolik dní se drží auditní záznam; 0 = nemazat. Poslední archivace záznamu, který je dosud v archivu, zůstává vždy | rozhodnuto 2026-12-21 (F4.17) |
| `applicant_role_id` | `int` | role hlavního uživatele žadatele o členství; přijetím se mění na `member_role_id`. Ve staré verzi pevná skupina 23 | `models/aro_group.php:32`, F4.5 |
| `backup_disks` | `string` | cíle oddělené čárkou; disk z `config/filesystems.php`, takže místní cesta, SFTP i S3 jsou konfigurace, ne kód | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_enabled` | `bool` | zapnutí plánované zálohy | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_encrypt` | `bool` | šifrování archivu; při odesílání mimo server doporučené | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_include_files` | `bool` | 5,7 GB fotek se nemusí vozit denně, databáze je to podstatné | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_keep_archives` | `int` | kolik archivů se na cíli drží; 0 = nemazat | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_keep_days` | `int` | jak dlouho se archiv drží, i když se vejde do počtu | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_password` | `string` | heslo k šifrovanému archivu — tajemství (P2) | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_path` | `string` | složka na cíli, do které archivy padají | kapitola 5.15, rozhodnuto 2026-10-21 |
| `backup_schedule` | `string` | jak často plánovaná záloha běží | kapitola 5.15, rozhodnuto 2026-10-21 |
| `ipv6_enabled` | `bool` | nový modul IPv6 (kapitola 5.18) | kapitola 5.18, rozhodnuto 2026-10-20 |
| `member_role_id` | `int` | role, kterou v organizaci dostane hlavní uživatel nového nebo přijatého člena; 0 = žádná. Ve staré verzi pevná skupina 22 | `models/aro_group.php:31`, F4.4 |

## Tajemství (4)

Ukládají se **zašifrovaně** a nesmí odejít v odpovědi. Stará verze je drží v otevřené podobě, což je samo o sobě nález:

`backup_password`, `email_password`, `google_maps_token`, `mapycz_token`

## Klíče, které se nepřevádějí (58)

Patří modulům, které se ruší, nebo jsou provozním stavem, který si nová verze vede jinak. Zdroj: kapitola 8, kapitola 12, rozhodnuto 2026-10-20.

`action_logs_active`, `cgi_arp_url`, `cgi_enabled`, `cron_last_active`, `cron_state`, `db_schema_version`, `device_autobackup_address`, `device_autobackup_enabled`, `device_autobackup_password`, `device_autobackup_username`, `eon_token`, `eon_url`, `imap_autocreate_ticket`, `imap_email`, `imap_enabled`, `imap_password`, `imap_reply_enabled`, `imap_reply_smtp_encryption`, `imap_reply_smtp_port`, `imap_reply_smtp_server`, `imap_server`, `imap_ticket_blacklist`, `imap_ticket_default_type`, `imap_ticket_from_time`, `imap_ticket_only_unseen`, `imap_ticket_voip_address`, `imap_ticket_voip_default_member`, `imap_ticket_voip_enabled`, `imap_ticket_voip_only_known_hosts`, `imap_ticket_voip_type`, `pasword_check_for_md5`, `phone_invoices_enabled`, `self_registration`, `self_registration_applicant_email_not_required`, `sms_driver`, `sms_driver_state2`, `sms_driver_state3`, `sms_driver_state4`, `sms_hostname2`, `sms_password2`, `sms_password3`, `sms_password4`, `sms_permit_extensions`, `sms_sender_number`, `sms_sim_card_number2`, `sms_test_mode3`, `sms_user2`, `sms_user3`, `sms_user4`, `ulogd_active_count`, `ulogd_active_min`, `ulogd_active_type`, `ulogd_enabled`, `ulogd_update_interval`, `ulogd_update_last`, `vtiger_integration`, `vtiger_member_fields`, `vtiger_user_fields`

Klíče, které by prefix zahodil, ale zůstat musí:

| klíč | proč zůstává |
| --- | --- |
| `self_registration_enable_additional_payment` | zapíná doplatek za připojení před členstvím při přijetí žadatele (F4.5) |
| `self_registration_enable_approval_without_registration` | rozhoduje, jestli jde přijmout žadatel bez odevzdané přihlášky; žadatele přijímá i verze bez samoregistrace (F4.5) |
| `sms_enabled` | modul SMS se portuje (8.1), jen se po převodu vypíná a jeho nastavení driverů je odložené (kapitola 12) — přepínač sám ale existovat musí |
