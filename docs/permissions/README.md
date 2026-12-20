# Katalog oprávnění a audit ACL (F2.4)

**Generovaný soubor — needitovat ručně.** Vzniká příkazem:

```bash
python3 docs/permissions/build.py
```

Oprávnění staré verze mají dvě pravdy a ani jedna nestačí sama: `axo_doc.xml` říká, co se v kódu **kontroluje**, a tabulky `axo`/`aco`/`acl`, co je v produkci **uděleno**. Katalog (`database/seeders/data/permissions.php`) je jejich sjednocení — **908 oprávnění**.

## Jméno oprávnění nese sekci, ne jen hodnotu

Sedmnáct hodnot se opakuje ve víc sekcích a znamenají různá práva: `Members_Controller.members` je členská agenda, `Notifications_Controller.members` jen notifikace. Pojmenovat obojí `members.*` by je slilo dohromady, takže jméno vzniká ze sekce i hodnoty a sekce se vynechá jen tam, kde se s hodnotou kryje:

| ve staré verzi | nově |
| --- | --- |
| `Members_Controller` × `members` × `edit_all` | `members.edit` |
| `Members_Controller` × `members` × `edit_own` | `members.edit.own` |
| `Notifications_Controller` × `members` × `edit_all` | `notifications.members.edit` |

Zdroj: kapitola 5.5, rozhodnuto 2026-10-20.

## Co dokumentace a produkce nevědí o sobě navzájem

### V produkci, ale nedokumentované (17)

- `Address_points_Controller` × `contact`
- `Address_points_Controller` × `invalid_address_point`
- `Api_Controller` × `account`
- `Api_Controller` × `account_log`
- `Api_Controller` × `account_token`
- `Dhcp_leases_Controller` × `dhcp_leases`
- `Keys_Controller` × `keys`
- `Members_Controller` × `applicants`
- `Members_Controller` × `notification_settings`
- `Network_map_Controller` × `network_map`
- `Office_Controller` × `keys`
- `Sequences_Controller` × `sequences`
- `Settings_Controller` × `keys_settings`
- `Settings_Controller` × `office_settings`
- `Speed_groups_Controller` × `speed_groups`
- `Ticket_system_Controller` × `ticket`
- `Work_reports_Controller` × `material`

Kdyby katalog vycházel jen z `axo_doc.xml`, jak plán původně psal, tahle oprávnění by zmizela a s nimi přístupy, které na nich stojí.

### Dokumentované, ale v produkci chybí (2)

- `VoIP_Controller` × `voip` — modul VoIP tahle instalace nemá, v kódu ale je
- `VoIP_Controller` × `voip_password` — modul VoIP tahle instalace nemá, v kódu ale je

Tři sekce měly v `axo_doc.xml` překlep nebo jinou velikost písmen; opravuje je `rules.py` podle živých dat, protože podle nich se ptá běžící aplikace:

| v dokumentaci | živá data | co bylo špatně |
| --- | --- | --- |
| `Connection_requests_Controller` | `Connection_Requests_Controller` | jiná velikost písmen než v živých datech |
| `Dns_Contoller` | `Dns_Controller` | chybějící `r` v `Controller` |
| `Ip_addressess_Controller` | `Ip_addresses_Controller` | tři `s` v `addresses` |

## Skupiny jsou strom, role spatie jsou ploché

`aro_groups` je strom o 24 skupinách a hloubce 11 a **pravidlo rodiče platí pro potomky** — `has_access()` si k uživatelově skupině dopočítá všechny její předky (`models/groups_aro_map.php:59`). spatie hierarchii rolí nezná, takže převod musí dědičnost **zploštit**: role dostane svá oprávnění a navíc všechna oprávnění svých předků.

Dnešních **1991 udělení** (pravidlo × skupina × akce) se tím rozpadne na **5135** dvojic role × oprávnění — tolik řádků zapíše převod do `role_has_permissions` a tolik jich hlásí jeho protokol.

**Co se tím ztrácí:** po zploštění se změna u rodičovské role nepropíše potomkům. Je to vědomá cena za to, že spatie je úložiště pod Policies (kapitola 5.5), a převod ji musí vypsat do reportu.

## Čísla převodu

| co | kolik |
| --- | ---: |
| skupin (`aro_groups` → `roles`) | 24 |
| přiřazení uživatelů (`groups_aro_map` → `model_has_roles`) | 9457 |
| udělení před zploštěním | 1991 |
| udělení po zploštění | 5135 |
| oprávnění v katalogu | 908 |
| oprávnění, o kterých rozhodla nová verze (`permissions-decided.php`) | 6 |
| oprávnění, se kterými pracuje `PermissionSeeder` | 914 |

Samotný převod dat dělá `freenetis:legacy:*` ve fázi 2b (F2b.4), protože potřebuje druhé připojení do staré MySQL. Tohle je jeho zadání a kontrolní čísla.
