# Archivace a mazání

Závazná pravidla jsou v `CLAUDE.md` (Archivace a mazání). Tady je, co
z nich plyne pro každý model, a co musí rozhodnout port agendy. Seznam
způsobů schválil zadavatel v F4.14 (2026-12-20).

## Tři způsoby

- **archiv** — model nese `SoftDeletes`. `DELETE {zdroj}/{id}` archivuje
  (Policy `delete`, právo staré verze `….delete`), `PUT {zdroj}/{id}/restoration`
  obnoví (Policy `restore`), `DELETE {zdroj}/{id}/permanently` smaže
  trvale (Policy `forceDelete`), a to jen záznam, který už je v archivu.
  Archiv vidí jen čtenář s právem (Policy `viewTrashed`), výpis ho nabízí
  filtrem `archive` (`docs/tables.md`, Archiv).
- **smazání** — model `SoftDeletes` nemá a `DELETE {zdroj}/{id}` maže
  doopravdy (Policy `delete`). Patří sem vazby, nastavení, fronty, cache
  a záznamy, jejichž smazání má něco uvolnit (`ip_addresses`).
- **nemazat** — Policy mazání odmítne. Finance, logy a historie. Doménové
  operace, které staré verze v financích mažou (vrácení importu výpisu,
  přepočet poplatků, smazání faktury), jsou pojmenované akce a rozhodne
  o nich port financí.

## Kdo a proč

- Model s archivem používá `App\Models\Concerns\Archives` (místo holého
  `SoftDeletes`), implementuje `App\Models\Contracts\Archivable` a drží
  jen `deleted_at`. Kdo a proč je v auditním záznamu (`docs/activity.md`):
  archivace zapíše událost `archived` s autorem a poznámkou
  v `properties.note`.
- Archivace jde přes dialog `ArchiveForm` (`GET {zdroj}/{id}/archival/create`,
  text je `confirm.archive` agendy) a `DELETE {zdroj}/{id}` s nepovinným
  tělem `{deleted_note}`, které ověří `ArchiveRequest`. Zapisuje doménová
  akce `ArchiveRecord` v transakci se zámkem řádku.
- Obnova zapíše `restored`; poslední `archived` v logu zůstane. Úklid
  logu nesmaže poslední `archived` záznamu, který je pořád v archivu.
- Odpověď nese `archived: {at, by?, note}` nebo `null`
  (`DescribesArchive`, z vazby `archival`). `by` je jméno toho, kdo
  archivoval, a dostane ho jen čtenář, kterému `UserPolicy::viewName` toho
  uživatele dovolí.

Doménové „smazání“, které je ve skutečnosti změna stavu (zamítnutí
žadatele, konec členství, vypnutí monitoringu), je vlastní akce, ne
tohle pravidlo.

## Práva

| Policy | právo | odkud |
| --- | --- | --- |
| `delete` | `{agenda}.delete` | stará verze |
| `viewTrashed` | `{agenda}.view_archived` | nové, `permissions-decided.php` |
| `restore` | `{agenda}.restore` | nové |
| `forceDelete` | `{agenda}.delete_permanently` | nové |

- Nová práva přibývají s portem agendy, jen ve variantě „všechny“.
- `restore` a `forceDelete` se ptají i na `view_archived`.
- Převod dá `view_archived` a `restore` každé roli s právem `….delete`
  (`App\Legacy\Acl\ArchiveRights`); `delete_permanently` nikomu, uděluje
  se příkazem `php artisan freenetis:permission:grant {role} {právo}`,
  který jméno mimo katalog odmítne.

## Jedinečné hodnoty

- Archivovaný záznam hodnotu uvolní: částečný index
  `CREATE UNIQUE INDEX … WHERE deleted_at IS NULL` (surovým SQL,
  `Blueprint` ho neumí) a pravidlo `Rule::unique(...)->withoutTrashed()`.
- Obnova záznamu, jehož hodnotu mezitím dostal jiný, odpoví 409 s důvodem
  (doménová akce `Restore{Model}` se zeptá předem a porušení indexu při
  souběhu převede na `Conflict`). Porušení jedinečnosti kdekoli jinde
  odpoví obecnou 409 (`bootstrap/app.php`), ne 500.
- Výjimky, které hodnotu drží i v archivu (rozhodnuto 2026-10-20,
  `docs/schema-baseline/README.md`): `users.login`,
  `affiliations.sequence_number`.

## Co musí port agendy pohlídat

- **Archivace nekaskáduje.** Potomci archivovaného záznamu zůstávají.
  Každý dotaz, export a výběr, který jde přes archivovaný model, musí
  archivované vynechat, nebo port rozhodne, že archivace potomky uvolní
  (pak je obnova nevrátí).
- **Skutečné smazání rodiče kaskádou smaže archivované potomky.** Kontrola,
  která smazání rodiče odmítá, se ptá i na archivované (`withTrashed()`).
- **Archivované řádky drží odkazy** (`RESTRICT`), takže rodiče, na které
  ukazují, trvale smazat nepůjde, dokud jsou v archivu.
- **Výběry a výchozí hodnoty** archivovaný záznam nenabízejí; záznam, který
  na archivovaný ukazuje, ho ukáže jako archivovaný (port VLAN: výchozí
  VLAN nového portu i výběr VLAN u portu).

## Modely

Zkratky ve sloupci „co jde s ním“: **C** = `ON DELETE CASCADE`,
**N** = `SET NULL`, **R** = bez akce (databáze smazání rodiče odmítne).
`(!)` = kaskáda, která ničí historii nebo archivovaný řádek. Odkazy na
řádky jsou ze staré verze (`Freenetis/application`), pokud není řečeno
jinak.

| model / tabulka | způsob | mazání ve staré verzi | co ho odmítne | co jde s ním | jedinečné | k rozhodnutí při portu |
| --- | --- | --- | --- | --- | --- | --- |
| Account / `accounts` | nemazat | Vlastní UI mazání není (`accounts.delete` a `accounts.transfers.delete` jsou v katalogu, ale žádný kód je nekontroluje). Raw `DELETE FROM accounts WHERE member_id` jen při smazání žadatele (`members.php:1273` → `models/member.php:1485`). Při `delete_former` se kreditní účet **nemaže**, jen přejmenuje na „Former member N“ (`members.php:3524-3529`) | nic (zůstatek ani převody se nekontrolují) | C `accounts_bank_accounts`, `variable_symbols`; N `transfers.origin_id/destination_id` (!) | – | (README). Mazání při odmítnutí žadatele musí odmítnout účet, který má převody, jinak N zničí stranu převodu |
| AccountAttribute / `account_attributes` | nemazat | žádné | – | R `accounts.account_attribute_id` | PK `id` (pevné hodnoty) | pevný výčet, UI k mazání není |
| AddressPoint / `address_points` | **archiv** | `address_points.php:1623`, `Address_points_Controller/address_point` → `address_points.address_point.delete`. Navíc se **sama maže, když osiří**: `models/address_point.php:779-807` (`update_address_point`), volá ji mazání zařízení (`devices.php:4831`) a úprava člena (`members.php:3335`). Fotka: `address_points.php:1422` `delete_photo` (právo upravit kategorii fotek nebo soubor) maže soubor, náhled i data na disku | `:1639` když ho používá člen, zařízení, bydliště nebo tiket (`models/address_point.php:491`); klíče (`keys`) se nepočítají, ty odmítne až DB přes R | C `address_points_contacts`, `address_points_files` (jen vazby, soubory fotek zůstanou); R z `members`, `members_domiciles`, `keys`, `devices`, `tickets` | – | stará verze s ním zachází jako s hodnotou, která zmizí, když ji nic nepoužívá. Úklid osiřelých bodů i kontrola na `:1639` musí počítat i archivovaná zařízení a členy, protože ti na bod pořád ukazují |
| Affiliation / `affiliations` | nemazat | jen nová verze (F4.19); konec členství je změna typu, návrat otevře tentýž vztah | – | C `members_fees`, `membership_interrupts`, `membership_transfers` (!); N `accounts.affiliation_id`; sama je C z `members` | `(operator_id, member_id)`, `(operator_id, sequence_number)` | – |
| AllowedSubnet / `allowed_subnets` | smazání | `allowed_subnets.php:226`, `allowed_subnets.allowed_subnet.delete(.own)`; samy se mažou v `update_enabled` (`allowed_subnets.php:355`) a při mazání podsítě (`subnets.php:1145-1150`) | nic | – | – | přepočítává ji systém, samostatně nemá smysl |
| AllowedSubnetsCount / `allowed_subnets_counts` | smazání | vlastní metoda není; smaže se, když se při úpravě vyprázdní počet (`allowed_subnets_counts.php:89`) | – | C z `members` | – |  |
| ApiAccount / `api_accounts` | smazání | `api_accounts.php:598`, `Api_Controller/account` → `api.account.delete` | nic | C `api_account_logs` (!) – auditní stopa účtu zmizí | `username` | + doporučit vypnutí (`enabled = false`) jako „archiv“; zvážit odmítnutí smazání, když má záznamy v logu. Při SOFT by `username` zůstal obsazený |
| ApiAccountLog / `api_account_logs` | nemazat | žádné (`api.account_log.delete` je v katalogu, nic ho nekontroluje) | – | C z `api_accounts` a z `users.responsible_user_id` | – |  |
| ApprovalTemplate / `approval_templates` | smazání | `approval_templates.php:421`, `approval/templates` → `approval.templates.delete` | `:438` šablona je použitá (`state > 0`); `:451` ještě má položky | N `jobs`, `requests`, `approval_template_items`; R `job_reports` | – | smazat jde jen nepoužitá |
| ApprovalTemplateItem / `approval_template_items` | smazání | `approval_template_items.php:346`, `approval.template_items.delete` | `:365` šablona je použitá (`state > 1`) | – | – |  |
| ApprovalType / `approval_types` | smazání | `approval_types.php:552`, `approval.types.delete` | `:571` typ je použitý (`models/approval_type.php:131`) | C `approval_template_items` | – |  |
| BankAccount / `bank_accounts` | nemazat | Vlastní UI mazání není (`accounts.bank_accounts.delete` nic nekontroluje). Jen `delete_former`: `members.php:3535-3539` smaže bankovní účty člena a bankovní převody s nimi jako původcem (`models/bank_transfer.php:568`) | – | C `accounts_bank_accounts`, `bank_accounts_automatical_downloads`; R `bank_statements`; N `bank_transfers.origin_id/destination_id` | – | jen jako součást mazání bývalého člena |
| BankAccountsAutomaticalDownload / `bank_accounts_automatical_downloads` | smazání | `bank_accounts_auto_down_settings.php:320`, `accounts.bank_account_auto_down_config.delete` | nic | – | – |  |
| BankStatement / `bank_statements` | rozhodne port financí | `bank_statements.php:299`, `accounts.bank_statements.delete`: v jedné transakci smaže navázané a závislé převody (`Transfer_Model::delete_transfer` vrací zůstatky, `models/transfer.php:718`), bankovní převody a výpis (`:342-360`). Plánovač maže prázdný automaticky stažený výpis (`scheduler.php:1305`) | nic | N `bank_transfers.bank_statement_id` (kód je ale maže sám) | – | je to jediná cesta, jak opravit chybný import, a obnova by nechala zůstatky dvojznačné. README přitom mazání převodů zakazuje v Policy, takže tuhle výjimku je potřeba výslovně pojmenovat |
| BankTransfer / `bank_transfers` | nemazat | vlastní mazání není (`accounts.bank_transfers.delete` nic nekontroluje); maže se s výpisem (viz výše) a v `delete_former` (`members.php:3537`, `:3543`) | – | – | – | samostatně (README); HARD jen spolu s výpisem |
| Cloud / `clouds` | smazání | `clouds.php:832`, `Clouds_Controller/clouds` → `clouds.delete`. Stejným právem se odebírají správci a podsítě: `remove_admin :957`, `remove_subnet :1005`, `bulk_remove :905` | nic | C `clouds_subnets`, `clouds_users` | – | zmizí s ním jen vazby |
| Comment / `comments` | smazání | `comments.php:638`, právo podle typu vlákna: účet → jen `members.comment.view` (`:665-667`, právo **zobrazit**), žádost o připojení → `connection_requests.request.edit`, log fronta → `log_queues.comments.delete`, práce → `comments.works.delete(.own)`, žádost → `comments.requests.edit`. Hlídače upozorní e-mailem | nic | – | – |  |
| CommentsThread / `comments_threads` | smazání | nikde se nemaže; když zmizí práce, žádost nebo účet, `comments_thread_id` se nastaví na NULL (N) a vlákno osiří | – | C `comments` | – | (dnes osiří) |
| ConnectionRequest / `connection_requests` | nemazat | žádné (`connection_requests.request.delete` nic nekontroluje); konec je změna stavu (schválit / zamítnout) | – | C z `members` (!) a `subnets` (!); N zařízení, šablona, typ, uživatelé | – | konec je stav. Pozor na C při smazání člena nebo podsítě |
| Contact / `contacts` | smazání | `contacts.php:716`, `users.additional_contacts.delete(.own)`; `address_points_contacts.php:264`, `address_points.contact.delete`; `private_phone_contacts.php:544`. Kontakt se smaže, je-li to jeho poslední vazba, jinak se jen odpojí (`models/contact.php:136`) | `contacts.php:751-763`: poslední e-mail nebo telefon uživatele smaže jen ten, kdo má `users.additional_contacts_admin_delete.delete` | C `users_contacts`, `address_points_contacts`, `contacts_countries`, `private_users_contacts` | – |  |
| Country / `countries` | nemazat | žádné (je tu příznak `enabled`) | – | C `address_points.country_id` (!), `contacts_countries` | – | vypíná se příznakem `enabled` |
| Device / `devices` | **archiv** | `devices.php:4764`, `devices.delete(.own)`. Vedlejší účinky `:4829-4835`: označí podsítě jako expirované, zavolá `update_address_point` (smaže zařízení i osiřelý adresní bod), přepočítá povolené podsítě. Hromadně raw `DELETE FROM devices`: `end_membership` (`members.php:3732`) a plánovač pro bývalé členy (`scheduler.php:1849`) přes `models/member.php:1498` (smaže i IP adresy člena a `subnets_owners`), a při mazání žadatele (`models/user.php:692`) | v kódu nic; DB odmítne přes R `dns_zones.ip_address_id` (DNS zóna na jeho IP) a `device_active_links_map.device_id` | C `ifaces` (→ `ip_addresses` → `messages_ip_addresses`, `ifaces_vlans`, `ifaces_relationships`), `device_admins`, `device_engineers`, `monitor_hosts`, `dhcp_leases`; N `connection_requests.device_id` | – | (README). Je potřeba rozhodnout, co archivace udělá s rozhraními a IP adresami (nález 1) a že hromadné raw mazání u bývalých členů archivaci obchází (nález 2) |
| DeviceActiveLink / `device_active_links` | smazání | `device_active_links.php:654`, `device_active_links.active_links.delete` | nic | C `device_active_links_map` | – |  |
| DeviceAdmin / `device_admins` | smazání | `device_admins.php:371`, `devices.admin.delete(.own)`; dále úprava `:195`, `:315` a mazání uživatele | nic | – | – |  |
| DeviceEngineer / `device_engineers` | smazání | `device_engineers.php:153`, `devices.engineer.delete` | `:170-173`: hlavního (prvního) technika smaže jen ten, kdo má `devices.main_engineer.delete` | – | – |  |
| DeviceTemplate / `device_templates` | smazání | `device_templates.php:996`, `device_templates.device_template.delete` | nic | N `connection_requests.device_template_id`; samotná je C z `enum_types` | – |  |
| DhcpLease / `dhcp_leases` | smazání | z UI ne; `models/dhcp_lease.php:202-209` při každé aktualizaci všechno smaže (`delete_all`) a vloží znovu | – | C z `devices` | – |  |
| DnsRecord / `dns_records` | smazání | úprava zóny maže odeslaná id (`dns.php:458`) | nic | C z `dns_zones` | – |  |
| DnsZone / `dns_zones` | smazání | `dns.php:917`, `dns.zone.delete` | nic | C `dns_records`, `dns_zones_map`; sama blokuje (R) smazání své IP adresy | – |  |
| EmailQueue / `email_queues` | smazání | `email_queues.php:495`, `email_queues.email_queue.delete`; hromadně neodeslané `:527` (stav NEW) a odeslané podle filtru `:561` (`models/email_queue.php:245`) | `:511`: jednotlivě odeslanou zprávu ne | N `tickets.email_queue_id`, `files.email_queue_id`, `prev_email_queue_id`; `files.php:824` zase odmítne smazat soubor, který je přílohou | – |  |
| EnumType / `enum_types` | smazání | `enum_types.php:304`, `enum_types.delete` | `:314` `read_only` | C `device_templates` (!); R `fees.type_id`; N `connection_requests.device_type_id` | – | ; navrhnout novou kontrolu „typ používá šablona“, protože C tiše smaže šablony zařízení |
| EnumTypeName / `enum_type_names` | nemazat | žádné | – | C `enum_types` | – |  |
| Fee / `fees` | smazání | `fees.php:406`, `fees.delete` | `:423` `readonly`; `:427` tarif je přiřazený (`members_fees`) | C `members_fees` (kontrola ho předem vyloučí) | – | smazat jde jen nepoužitý |
| File / `files` | **archiv** | `files.php:804`, legacy `Files_Controller/files` → rozhodnuté `files.delete`; data na disku smaže hned (`:835`). Dále `address_points.php:1422` (fotka a náhled) a `ticket_system.php:4662` `delete_attachment` (**v metodě není kontrola ACL**, jen modul tiketů v konstruktoru `:40`) | `:824` soubor je přílohou e-mailu | C `address_points_files`, `tickets_files`; R `files.file_id` (vlastní odkaz) | `path` už ne – unikátnost zrušila `2026_10_27_110000` (zůstal index) | (README); data z disku smazat až při skutečném smazání |
| FileCategory / `file_categories` | smazání | `file_categories.php:584`, legacy `File_categories_Controller/file_categories` (v katalogu není, nejspíš → `files.delete`), nebo právo upravit kategorii | nic | C `files.file_category_id` (!), C podkategorie; `file_categories_permissions` už není (`2026_11_13_100200`) | – | (živé i archivované), jinak C natvrdo smaže měkce mazané soubory |
| Iface / `ifaces` | **archiv** | `ifaces.php:2543`, `ifaces.iface.delete(.own)`; tímtéž právem `remove_from_bridge :2605` a `remove_from_link :2654` (smaže spoj, je-li rozhraní v něm poslední, `:2686-2696`) | `:2573` rozhraní ještě má IP adresu | C `ifaces_vlans`, `ifaces_relationships` (obě strany), `ip_addresses` | – | (README). Pod archivovaným zařízením stačí zůstat připojené; vlastní `deleted_at` je potřeba jen pro archivaci jednoho rozhraní |
| IfacesRelationship / `ifaces_relationships` | smazání | `remove_from_bridge` (`models/ifaces_vlan.php:84`), úprava rozhraní `ifaces.php:2284`, `:2352`, `:2364` | nic | – | – |  |
| IfacesVlan / `ifaces_vlans` | smazání | `vlans.php:466` `remove_from_port` (**bez kontroly ACL**), `ifaces.php:2300`, `:2341`, `devices.php:6513` | `vlans.php:485` výchozí VLAN portu | C z `ifaces`, `vlans` | – |  |
| Invoice / `invoices` | rozhodne port financí | `invoices.php:1670`, `accounts.invoices.delete` | nic | C `invoice_items`; sama je C z `members` (!) a `sequences` (!). Na převody cizí klíč nemá, zůstatky se nemění | – | stará verze maže natvrdo, README říká NONE. Pokud NONE platí, přestává existovat možnost, kterou stará verze má – musí to být výslovné rozhodnutí. Jinak HARD s `accounts.invoices.delete` |
| InvoiceItem / `invoice_items` | smazání | `invoice_items.php:372`, `accounts.invoices.delete` | nic | – | – | (součást úpravy faktury) |
| IpAddress / `ip_addresses` | smazání | `ip_addresses.php:932`, `ip_addresses.ip_address.delete(.own)`. **Když má podsíť vlastníka, adresa se nemaže, ale vrátí vlastníkovi** (`:989-996`: `member_id`, rychlostní třída, `iface_id = NULL`); jinak se smaže (`:1000`). Hromadně raw: `models/ip_address.php:670`, `:700`, `:714` (podsíť, přidání), `models/member.php:1517` | `:961` IP adresa je DNS serverem nějaké zóny | C `messages_ip_addresses`; R `dns_zones`, `dns_zones_map` | `ip_address` | (README): smazání má adresu uvolnit |
| Job / `jobs` | smazání (jen nezamčené) | `works.php:1914`, `works.work.delete(.own)`; smaže hlídače `:1966`, pošle e-mail. Dále mazání uživatele (`models/user.php:702`) a výkazu (C, `models/job_report.php:442`) | `:1931` práce je zamčená (`state > 0`) | N `previous_rejected_work_id`; vlákno komentářů osiří (N); hlasy jsou polymorfní a nemažou se (v `:1914-1994` se nemaže žádný hlas – jestli mohou při `state = 0` vůbec existovat, jsem neověřil) | – | pro nezamčenou práci (koncept); zamčená = NONE |
| JobReport / `job_reports` | smazání (jen nezamčené) | `work_reports.php:3289`, `work_reports.work_report.delete(.own)`; smaže materiál `:3351`, hlídače `:3359`, pošle e-mail | `:3312` výkaz je zamčený | C `jobs`; R `job_report_materials` (proto je kód maže sám) | – | pro nezamčený výkaz |
| JobReportMaterial / `job_report_materials` | smazání | s výkazem (`:3351`) a při úpravě (`work_reports.php:2843`) | – | – | – |  |
| Key / `keys` | **archiv** | `keys.php:772`, `Keys_Controller/keys` → `keys.delete` | nic | C `key_borrowings` (!) – zmizí historie výpůjček | `name` | S klíčem by zmizela historie výpůjček. Při portu `name` jedinečné jen mezi klíči v provozu (částečný index). |
| KeyBorrowing / `key_borrowings` | nemazat | vlastní mazání není; mizí s klíčem | – | C z `keys`; R `users` | – | (jen s klíčem) |
| Link / `links` | smazání | `links.php:840`, `links.link.delete` | `:857` spoj ještě používá nějaké rozhraní | N `ifaces.link_id` | – | Archivované rozhraní ale `link_id` drží: kontrola na `:857` a automatické mazání v `ifaces.php:2686` musí rozhodnout, jestli se počítá |
| LocalSubnet / `local_subnets` | smazání | plánovač: `TRUNCATE` a nové naplnění (`scheduler.php:2070`, `models/local_subnet.php:75`) | – | – | `network_address` |  |
| Log / `logs` | nemazat | z UI ne; partitions starší 31 dnů se zahazují (`models/log.php:101`); v novém udržuje retence (`2026_11_13_100000`) | – | R `logs.user_id` – **nový** cizí klíč v baseline | – | (jen retence) |
| LogQueue / `log_queues` | nemazat | mazání není; `close_log`, `close_logs` (`log_queues.php:368`, `:419`) mění stav | – | N `comments_thread_id`, `closed_by_user_id` | – |  |
| LoginLog / `login_logs` | nemazat | žádné | – | C z `users` | – |  |
| MailMessage / `mail_messages` | smazání | `mail.php:700`, hromadně `:781`, ze schránek `:248` a `:426`; smí jen odesílatel nebo příjemce, ACL žádné. Každá strana má svůj příznak `from_deleted`/`to_deleted`, řádek se smaže, až ho smažou obě (`mail.php:736-760`) | – | C z `users.from_id`/`to_id` (smazání uživatele vezme i kopii druhé strany) | – | vlastní měkké mazání po stranách už má |
| Material / `materials` | smazání | `work_reports.php:2237`, `work_reports.material.delete` | `:2249` materiál je na nějakém výkazu | R `job_report_materials` | – |  |
| Member / `members` | **archiv** | Dvě cesty, obě s `members.delete`. (a) `members.php:1234` `delete_applicant`, jen typ žadatel (`:1251`): smaže uživatele i s jejich závislostmi (`:1266-1270`), účty (`:1273`), člena; aktivuje oznámení o odmítnutí členství. (b) `members.php:3490` `delete_former`, jen bývalý člen déle než `member_former_limit_years` (`:3511`): přejmenuje kreditní účet, smaže bankovní účty a bankovní převody, smaže člena. Řádného člena smazat nejde – jeho konec je `end_membership` (změna stavu) | (a) člen není žadatel; (b) nesplněný limit let (`helpers/condition.php:336`); nově ten, kdo je provozovatel (R `operators`) | C `members_domiciles`, `members_whitelists`, `affiliations` (→ `members_fees`, `membership_interrupts`, `membership_transfers` obou stran; N `accounts.affiliation_id`), `users` (→ dalších ~20), `invoices` (!), `subnets_owners`, `allowed_subnets`, `allowed_subnets_counts`, `tickets` (!), `connection_requests` (!); N `accounts`, `bank_accounts`, `transfers`, `ip_addresses` | `affiliations.sequence_number` | ve schématu (README), ale obě cesty staré verze jsou čištění. Smazání bývalého člena je retence → skutečné smazání (forceDelete), ne archiv; odmítnutí žadatele archivem být může. Obnova člena musí obnovit i jeho uživatele (bez kaskády). **Rozhodnuto ve F4.5:** odmítnutý žadatel jde do archivu se svými uživateli a zařízeními, obnova (`RestoreMember`) vrátí uživatele a zařízení archivované s ním (IP adresy ne), trvalé smazání odmítne, co na něm visí (`WhatHoldsMember`). Bývalý člen se nemaže: `delete_former` ve staré verzi končilo chybou |
| MembersDomicile / `members_domiciles` | smazání | úprava člena odstraní duplicitu (`members.php:3341`) a osiřelý adresní bod (`:3335`) | – | C z `members` | – |  |
| MembersFee / `members_fees` | smazání | `members_fees.php:762`, `members.fees.delete(.own)`; po smazání přepočítá poplatky (`:797`, smaže a znovu vytvoří strhávací převody, `accounts.php:649` → `models/account.php:456`) a znovu aktivuje zprávy | `:779` tarif přerušení členství (jen ke čtení) | N `membership_interrupts.members_fee_id`; sama je C z `affiliations` a `fees` | – | obnova by vyžadovala přepočet taky, historii nesou převody |
| MembersWhitelist / `members_whitelists` | smazání | `members_whitelists.php:578`, `members_whitelists.whitelist.delete(.own)`; znovu aktivuje zprávy | nic | – | – |  |
| MembershipInterrupt / `membership_interrupts` | smazání | `membership_interrupts.php:555`, `members.membership_interrupts.delete(.own)`; smaže i svůj tarif (`:588`), případně vynuluje datum odchodu (`:579-585`), přepočítá poplatky | nic | C z `affiliations`; N z `members_fees` | – | (Policy už existuje: `MembershipInterruptPolicy::delete`) |
| MembershipTransfer / `membership_transfers` | smazání | `membership_transfers.php:539`, `membership_transfers.membership_transfer.delete(.own)` (z pohledu kteréhokoli z obou členů); maže se i při obnově členství (`members.php:3842`, `models/membership_transfer.php:167`) | nic | C z obou `affiliations` | – |  |
| Message / `messages` | smazání | `messages.php:1121`, `messages.message.delete`; `deactivate :1083` je změna stavu | `:1140` jen uživatelské zprávy, systémové smazat nejde | C `messages_automatical_activations`, `messages_ip_addresses`; `email_queues.message_id` cizí klíč nemá (zůstane viset) | – |  |
| MessageIpAddress / `messages_ip_addresses` | smazání | `redirect.php:367`, `:529`, `redirect.delete` („zrušit přesměrování“); notifikace `notifications.php:1613`, `:1627` | nic | – | PK (`message_id`, `ip_address_id`) |  |
| MessagesAutomaticalActivation / `messages_automatical_activations` | smazání | `messages_auto_settings.php:465`, `messages.auto_config.delete` | nic | – | – |  |
| MonitorHost / `monitor_hosts` | smazání | `monitoring.php:363`, `monitoring.delete(.own)`; hromadně `:329`, `:269`, `disable_monitoring :483` (`models/monitor_host.php:324`). Smazání se v UI hlásí jako „monitorování vypnuto“ | nic | C z `devices` | – | smazání je tu vypnutí |
| Operator / `operators` | nemazat | jen nová verze (F4.19); ve staré je to člen 1, kterého smazat nejde | – | R ze všech tabulek s `operator_id` | `member_id` | – |
| OperatorDefaultFee / `operator_default_fees` | smazání | jen nová verze; ve staré poplatky člena 1 (`members_fees.php:762`) | – | sama je C z `fees` | – | právo rozhodne port poplatků |
| PrivateUsersContact / `private_users_contacts` | smazání | `private_phone_contacts.php:544`, `private_phone_contacts.contacts.delete.own` (v katalogu je jen `.own`); smaže kontakt, je-li to jeho poslední vazba, jinak jen vazbu | nic | – | – |  |
| Request / `requests` | smazání (jen nezamčené) | `requests.php:1661`, `requests.request.delete(.own)`; smaže hlídače, aktualizuje stav šablony, pošle e-mail | `:1684` žádost je zamčená | vlákno osiří (N); hlasy zůstanou (jako u práce) | – | pro nezamčenou žádost |
| Sequence / `sequences` | smazání | `sequences.php:472`, `sequences.delete` | `:486-495`: na řadu odkazuje faktura – kontroluje se ale jen u typu faktura; u jiných typů je `$count` nedefinovaný a smazání projde | C `invoices.sequence_id` (!); N `affiliations.sequence_id`; R `keys.sequence_id` | – | , kontrolu je třeba přenést správně (pro každý typ) |
| SmsMessage / `sms_messages` | smazání (jen neodeslané) | `sms.php:333` `delete_unsended`, `sms.delete` – hromadně odchozí neodeslané | jen neodeslané | C z `users`; N vlastní odkaz | – | pro neodeslané, ostatní NONE |
| SpeedClass / `speed_classes` | smazání | `speed_classes.php:539`, `speed_classes.delete` | nic | N `subnets.applicant_/regular_member_speed_class_id`, `ip_addresses.speed_class_id` (adresy tiše přijdou o QoS) | – |  |
| SpeedGroup / `speed_groups` | smazání | `speed_groups.php:901`, `speed_groups.delete`; podskupiny a podsítě přepojí na svého rodiče (`:921-931`) | nic | N `subnets`, `ip_addresses`, podskupiny | – |  |
| Street / `streets` | smazání | `streets.php:809`, `address_points.street.delete`; dále `validate_all` (`:187`, smaže nepoužité ulice `:226`, `:388`) a `merge_duplicities` (`:480`, přepojí adresní body a smaže duplikát `:538`) | `:829` ulici používá adresní bod | C `address_points.street_id` (!) | – | Kontrola i „nepoužité ulice“ musí počítat archivované adresní body, jinak C natvrdo smaže měkce mazané |
| Subnet / `subnets` | **archiv** | `subnets.php:1101`, `subnets.subnet.delete`: smaže adresy vlastníka (`:1139`, `models/ip_address.php:670`), `subnets_owner` (`:1142`), povolené podsítě s přepočtem (`:1145-1150`) | `:1129` podsíť má IP adresy bez vlastníka (skutečně přidělené) | C `clouds_subnets`, `subnets_owners`, `allowed_subnets`, `ip_addresses`, `connection_requests` (!) | – | (README). Je potřeba rozhodnout, jestli archivace smaže adresy vlastníka a povolené podsítě jako stará verze (pak je obnova nevrátí), nebo je nechá (pak zůstanou obsazené a aktivní) |
| SubnetsOwner / `subnets_owners` | smazání | `subnets.php:1053` (úprava), `:1142` (mazání), raw u bývalých členů (`models/member.php:1522`) | – | C z `subnets`, `members` | – |  |
| TableColumnChoice / `table_column_choices` | smazání | jen nová verze (`TableColumnChoiceController.php:24`) | – | C z `users` | (`user_id`, `table`) |  |
| TableView / `table_views` | smazání | jen nová verze (`TableViewController.php:74`, `TableViewPolicy::delete`) | – | C `table_view_defaults`; C z `users` | (`table`, `user_id`, `name`); jeden veřejný výchozí na tabulku |  |
| TableViewDefault / `table_view_defaults` | smazání | jen nová verze (`SaveTableView.php:45`, `:64`) | – | C z `users`, `table_views` | (`user_id`, `table`) |  |
| Ticket / `tickets` | **archiv** | **žádné** (`ticket_system.ticket.delete(.own)` je v katalogu, nic ho nekontroluje); maže se jen příloha (`ticket_system.php:4662`) | – | C `tickets_changes`, `tickets_comments`, `tickets_files`, `tickets_users`; R `tickets_reminders`, `job_reports.ticket_id`; N `jobs.ticket_id`; sám je C z `members` (!) | – | (README) – nová možnost, stará verze ji nemá |
| TicketsChange / `tickets_changes` | nemazat | žádné | – | C `tickets_changes_details` | – |  |
| TicketsChangesDetail / `tickets_changes_details` | nemazat | žádné | – | – | – |  |
| TicketsComment / `tickets_comments` | nemazat | žádné | – | C z `tickets`; N `user_id` | – | (jde jen s tiketem) |
| TicketsReminder / `tickets_reminders` | smazání | systém je odstraní při změně stavu (`ticket_system.php:1834`, `:2290-2295`, `:3613`, `:3622`; `models/tickets_reminder.php:80`, `:168`) | – | R na `tickets` a `users` (zablokují jejich skutečné smazání) | – |  |
| Town / `towns` | smazání | `towns.php:782`, `address_points.town.delete`; `validate_all` (`:171`, maže ulice i obec `:215-219`), `merge_duplicities` (`:417`, `:484`) | `:800` obec používá adresní bod | C `address_points.town_id` (!); N `streets.town_id` | – | , kontrola musí počítat archivované body (jako u ulice) |
| Transfer / `transfers` | nemazat | z UI ne (`accounts.transfers.delete` nic nekontroluje). Maže se s výpisem (`delete_transfer` vrací zůstatky) a při přepočtu poplatků (strhávací převody se smažou a vytvoří znovu: `accounts.php:549`, `:649`, `:742` → `models/account.php:456`, `:502`, `:543`) | – | N `bank_transfers.transfer_id`, `jobs`/`job_reports.transfer_id`; R `previous_transfer_id` | – | pro uživatele (README); HARD smí systém (přepočet, vrácení importu) |
| Translation / `translations` | smazání | `translations.php:291`, `translations.translation.delete` | nic | – | – |  |
| User / `users` | **archiv** | `users.php:374`, `users.delete(.own)`; smaže hlídače (`:410`). Mazání žadatele smaže i závislosti (`models/user.php:692`) | `:385` uživatel sdružení; `:398` hlavní uživatel člena; `:404` má závislé záznamy (zařízení, práce, správce/technik zařízení, kontakty, telefonní faktury; `models/user.php:653`) | C `users_contacts`, `users_keys`, `private_users_contacts`, `user_favourite_pages`, `clouds_users`, `devices`, `device_admins`, `device_engineers`, `jobs`, `job_reports`, `requests`, `mail_messages`, `sms_messages`, `comments`, `files.creator_id` (!), `file_categories.creator_id` (!), `login_logs`, `api_account_logs.responsible_user_id`, `user_dashboards`, `table_*`; R `keys`, `key_borrowings`, `tickets`, `tickets_reminders`, `votes`, `logs` (nový), `api_accounts`; N řada dalších | `login` | (README). **Rozhodnuto ve F4.6:** archivaci zastaví zařízení, jejich správa a servis, práce a role v jiné organizaci (`ArchiveUser`), kontakty ne; hlavní uživatel jen se svým členem, nikdo sám sebe; trvalé smazání zastaví `WhatHoldsUsers` |
| UserDashboard / `user_dashboards` | smazání | jen nová verze | – | C z `users` | `user_id` |  |
| UserFavouritePage / `user_favourite_pages` | smazání | `user_favourite_pages.php:378`, smí jen vlastník (`:389`) | – | C z `users` | – |  |
| UsersKey / `users_keys` | smazání | `users_keys.php:222` – kontroluje **`acl_check_new`** → `users.keys.new(.own)`, ne `.delete` | nic | C z `users` | – |  |
| VariableSymbol / `variable_symbols` | smazání | `variable_symbols.php:393`, `variable_symbols.delete(.own)` | `:429` symbol nese nějaký bankovní převod (`models/variable_symbol.php:118`) | C z `accounts` | `variable_symbol` | nepoužitý symbol se má uvolnit, použitý smazat nejde |
| Vlan / `vlans` | **archiv** | `vlans.php:436`, `vlans.vlan.delete` | nic | C `ifaces_vlans` (VLAN zmizí ze všech portů) | `tag_802_1q` | Archiv od F4.14 (vzor). Vazby `ifaces_vlans` archivace nechává, obnova VLAN vrátí na porty; skutečné smazání je smaže kaskádou. Výchozí VLAN portu archivaci ani smazání nebrání (jako stará verze). Tag je jedinečný jen mezi VLANy v provozu; obnova při obsazeném tagu odpoví 409. |
| Vote / `votes` | smazání | `votes.php:734`, bez ACL: jen vlastní hlas s právem hlasovat (`:810`); dále `requests.php:341`, `works.php:361` (prázdný nový hlas odstraní starý) | `:785` předmět není ve stavu nový/otevřený | R z `users` | – |  |
| Watcher / `watchers` | smazání | `models/watcher.php:200-235` (podle předmětu nebo skupiny), přepnutí `ticket_system.php:4008`, `settings.php:2609`, `:2631` | – | polymorfní (`type`, `fk_id`), cizí klíč nemá | – |  |

## Nálezy ze soupisu staré verze

1. **Archivované zařízení, rozhraní nebo podsíť drží „živé“ děti.** Laravel `SoftDeletes` nekaskáduje. `ip_addresses` (bez `deleted_at`) pod archivovaným rozhraním nebo zařízením zůstanou obsazené (`unique(ip_address)`) a každý dotaz pro export (DHCP, QoS, přesměrování, DNS), který nejde přes `devices.deleted_at`, je dál vydá. Stará verze je mazáním uvolňovala a měnila přitom stav (`set_expired_subnets`, `update_enabled`, `devices.php:4829-4835`). To je v rozporu s argumentem v README pro `ip_addresses` („smazání ji má uvolnit“) – archivace zařízení musí buď adresy uvolnit (a obnova je nevrátí), nebo je všechny dotazy musí filtrovat.
2. **Raw `DELETE FROM devices` u bývalých členů obchází archiv.** `end_membership` (`members.php:3732`) i plánovač (`scheduler.php:1849`) volají `models/member.php:1498`, který natvrdo smaže zařízení, IP adresy a `subnets_owners`. Při přenosu se musí rozhodnout, jestli je to archivace, nebo skutečné smazání.
3. **Skutečné smazání rodiče natvrdo smaže měkce mazané děti přes C:** `file_categories` → `files`, `streets`/`towns`/`countries` → `address_points`, `members` → `users`/`tickets`/`invoices`, `users` → `devices`/`files.creator_id`/`file_categories`. Kontroly staré verze (`streets.php:829`, `towns.php:800`, `validate_all`) se musí ptát i na archivované řádky (`withTrashed`), jinak se měkké mazání tiše obejde. U kategorie souborů stará verze žádnou kontrolu nemá – je potřeba přidat novou.
4. **Smazání člena ve staré verzi je čištění, ne archiv.** Řádného člena smazat nejde (konec je `end_membership`). Maže se jen žadatel (`members.php:1234`) a bývalý člen po `member_former_limit_years` (`members.php:3490`, retence). Retenční smazání by mělo být `forceDelete` – archiv by osobní údaje držel dál. `MemberPolicy::delete` (Laravel `:58`) pokrývá jen bývalého člena, smazání žadatele v ní není.
5. **Unikátní hodnoty, které blokují nové založení:** `users.login` (archivovaný žadatel, který se přihlásí znovu, svůj login nedostane), `keys.name`, `api_accounts.username`, `variable_symbols.variable_symbol` (`vlans.tag_802_1q` od F4.14 hlídá částečný index). U SOFT tabulek je unikátní jen `users.login` a `affiliations.sequence_number` (README je drží záměrně); unikátnost `files.path` už zrušila migrace `2026_10_27_110000`. Klíče a API účty by archivací narazily, pokud se index nezmění na částečný.
6. **Finance: stará verze maže víc, než README dovoluje.** `bank_statements.php:299` smaže výpis i s bankovními převody a převody a vrátí zůstatky (vrácení importu). `invoices.php:1670` maže fakturu natvrdo bez kontroly. Přepočet poplatků (`accounts.php:549`, `:649`, `:742`) maže strhávací převody a vytváří je znovu, stejně tak `members_fees.php:797` a `membership_interrupts.php:590`. Pravidlo „mazání převodů zakazuje Policy“ potřebuje pojmenované výjimky, jinak nová verze přijde o vrácení importu a o mazání faktur.
7. **„Smazání“, které je ve skutečnosti změna stavu:** IP adresa v podsíti s vlastníkem se jen vrátí vlastníkovi (`ip_addresses.php:989-996`); `monitoring/delete` je v UI „vypnout monitorování“; hlas a odběr jsou stav; `mail_messages` mají vlastní měkké mazání po stranách (`from_deleted`/`to_deleted`); žádost o připojení, log fronta a tiket ve staré verzi smazat nejdou vůbec (konec je stav). Archivace tiketu je tedy nová možnost.
8. **Kaskády, které ničí historii:** `api_accounts` → `api_account_logs`, `keys` → `key_borrowings`, `members`/`subnets` → `connection_requests`, `sequences` → `invoices`, `enum_types` → `device_templates`, `users` → `files` (podle autora) a `mail_messages` druhé strany. Přes skutečné smazání se ztratí, takže stojí za zvážení odmítnutí (R) nebo archiv rodiče (klíč, API účet).
9. **Skryté odmítnutí v DB místo kontroly v kódu:** zařízení s IP adresou, na které běží DNS zóna (R `dns_zones.ip_address_id`, zkontroluje ho jen `ip_addresses.php:961`); adresní bod s klíčem (R `keys.address_point_id`, `count_all_items` ho nepočítá); uživatel s tikety, výpůjčkami, hlasy nebo upomínkami; a nově uživatel s jakýmkoli řádkem v `logs` (R, cizí klíč přidaný v baseline – stará `logs` ho neměla), což skutečné smazání aktivního uživatele prakticky znemožní. Také archivované řádky drží R odkazy, takže rodiče, na které ukazují (adresní bod, uživatel), skutečně smazat nepůjde.
10. **Chyby ve staré verzi, které se nemají přenést, a osiřelé záznamy:** `ticket_system.php:4662` `delete_attachment` a `vlans.php:466` `remove_from_port` nekontrolují v metodě žádné ACL; mazání komentáře k účtu chce jen `members.comment.view` (`comments.php:665-667`); `users_keys.php:235` maže s právem `.new`; `sequences.php:486-490` kontroluje faktury jen u typu faktura (`$count` je jinak nedefinovaný). Polymorfní vazby se s rodičem nemažou – `comments_threads` a `votes` u smazané práce nebo žádosti zůstanou osiřelé, `email_queues.message_id` cizí klíč nemá.
