# Odložené věci

Co převedené části ještě nemají, protože čekají na jinou agendu. Kdo převádí
agendu, udělá všechny řádky u ní, nebo jim dá nový cíl; **kdo něco odloží,
zapíše to sem**, ne jen do komentáře nebo zprávy commitu. Metoda Policy, na
kterou se v `app/` ani v `routes/` nikdo neptá, je odložená akce a má tu řádek.
Výjimkou jsou třídní varianty (`editAny…`), na které se ptají jiné Policy.

Seznam doplňuje soupis agendy (`docs/port-playbook.md`, krok 1), nenahrazuje
ho: je tu jen to, co chybí v **už převedených** stránkách, a co má jiná agenda
udělat kvůli záznamu, který už převedený je.

Co rozhodnout o archivaci a mazání, říká u každého modelu
`docs/deleting.md` (poslední sloupec tabulky Modely a oddíl Nálezy). Co přidává
`enterprise`, je v `~/.claude/plans-recovered/enterprise-do-planu.md`, oddíl 4.

## Společné části, před financemi

Píšou se jednou pro všechny agendy (`docs/events.md`, Co je rozhodnuto). Kdy
a pod jakým ID, rozhodne zadavatel: první agenda, která některou potřebuje, to
dá do návrhu jako rozhodnutí.

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| komentáře: přidání, úprava, mazání; teď se jen čtou u uživatele a na účtu člena | `UserCommentTable`, `AffiliationAccountResource`, `AffiliationPolicy::createAccountComment` | `comments/add`, `add_thread`, `edit`, `delete` |
| přílohy | vlastní vrstva nad `App\Models\File` | `files`, přílohy tiketů, fotky adresního bodu (`address_points/add_photo`, `edit_photo`, `delete_photo`) |
| export výpisů (CSV, XLSX) | tabulková vrstva, `docs/tables.md` | `export` |

## Adresy a kontakty (5.1)

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| zbytek agendy: město a ulici jde jen přidat z formuláře, adresní bod jen vybrat | `TownController`, `StreetController`, `AddressPointPolicy` | `address_points`, `address_points_contacts`, `towns`, `streets` |
| osiřelý adresní bod po změně adresy člena zůstává | `UpdateMember`, `ResolveAddressPoint` | `update_address_point` ho smazala |
| odkaz z adresy člena a uživatele na adresní bod | `routes.ts` ve frontendu, `AddressPointResource` | odkaz na `address_points/show` |
| převodník uložených filtrů (`filter_queries`) a mapování polí členů, uživatelů a VLAN | převod (`app/Legacy`), `docs/tables.md`, Uložené pohledy | uložené a výchozí filtry výpisů |
| export kontaktů (vCard) z výpisů i ze stránky člena | `MemberPolicy::exportContacts` | `export/vcard` |

## Přerušení a převody členství (s financemi, 5.2)

Plán je nejmenuje, k financím je zařadil zadavatel (23. 12. 2026). Přerušení mění strhávané příspěvky.

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| přidání, úprava a smazání přerušení; teď se jen čtou | `AffiliationPolicy::newMembershipInterrupt`, `MembershipInterruptPolicy`, `MemberInterruptTable` | `membership_interrupts/add`, `edit`, `delete` |
| přidání, úprava a zrušení převodu členství; teď se jen ukazuje | `AffiliationPolicy::newMembershipTransfer`, `editMembershipTransfer`, `deleteMembershipTransfer` | `membership_transfers/add`, `edit`, `delete` |

## Finance (5.2)

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| převody: řádková akce ve výpisu členů, odkaz z účtu člena, platební kalkulačka | `MemberTable`, `AffiliationActions`, `AffiliationPolicy::viewTransfers`, `usePaymentCalculator` | `transfers/show_by_account`, `transfers/payment_calculator` |
| „Zaplaceno do“ a měsíční členský příspěvek na účtu člena, jen u člena, ne u žadatele a bývalého; „Zaplaceno do“ až po zaplacení vstupního příspěvku | `AffiliationAccountResource`, `accountPart.tsx`; charakterizační test | `members/show`: `ExpirationCalcService`, `get_regular_member_fee_by_member_date` |
| platba členského příspěvku v hotovosti | `MemberPolicy::createTransfers` | `transfers/add_member_fee_payment_by_cash` |
| tarify člena | `AffiliationPolicy::viewFees` | `members_fees/show_by_member` |
| správa variabilních symbolů | `AffiliationPolicy::manageVariableSymbols` | `variable_symbols/show_by_account` |
| odkaz z pořadového čísla ve výpisu členů na číselnou řadu | `MemberTable` | `sequences/show` |
| součty pod sloupci výpisu | tabulková vrstva, `docs/tables.md`, Co výpisy zatím neumí | součty v mřížkách financí |
| smazání subjektu bez vztahu a bývalých členů po lhůtě | `MemberPolicy::delete`, `docs/operators.md` | `members/delete_former` |

## Síť (5.3)

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| záložka „Zařízení“ člena; akce „zařízení“ ve výpisu uživatelů; odkazy na zařízení a IP adresy u VLAN a uživatele | `docs/api/members.md`, `UserTable`, `VlanDeviceTable`, `UserDeviceTable` | `devices/show_by_user` |
| řádkové akce zařízení na stránce VLAN: zobrazit, upravit, smazat | `VlanDeviceTable` | `devices/show`, `edit`, `delete` |
| přidání a odebrání správce a technika zařízení | `UserDeviceTable` | `device_admins`, `device_engineers` |
| odebrání VLAN z portu | `DELETE ifaces/{iface}/vlans/{vlan}` | `vlans/remove_from_port`, bez kontroly práva |
| čas poslední změny zařízení, podsítě, IP adresy a rozhraní | `docs/activity.md` | „naposledy změněno“ |
| povolené podsítě člena | `MemberPolicy::viewAllowedSubnets` | `allowed_subnets/show_by_member` |
| žádosti o připojení člena | `MemberPolicy::viewConnectionRequests` | `connection_requests/show_by_member` |
| ke kterému vztahu patří IP adresa a tarif: **nerozhodnuto, nic se nestaví** | `docs/operators.md` | vše viselo na členovi |

## Práce (5.4)

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| práce, výkazy a žádosti uživatele: odkazy ze stránky člena i uživatele, akce „práce“ ve výpisu | `MemberPolicy::viewWorks`, `editWorks`, `viewRequests`, `UserPageResource`, `UserTable` | `works`, `work_reports`, `requests` (`show_by_user`) |
| tikety na stránce člena: detail, přidání, úprava, komentář, změna stavu; teď se jen čtou | `MemberTicketTable`, `TicketPolicy` | `ticket_system/show`, `add`, `edit`, `add_comment`, `change_ticket_state` |
| hledání textu v HTML popisu tiketu | `docs/porting/plain-text.md` | hledalo v uloženém HTML |

## Zprávy a přesměrování (5.5)

Události už existují (`docs/events.md`); chybí, kdo je poslouchá.

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| uvítací zpráva | `MemberCreated`, `UserAdded` | `members/add`, `users/add` |
| ověřovací e-mail: volba „poslat ověřovací zprávu“ ve formuláři nového člena, zpráva po přidání kontaktu a její opětovné poslání | `NewMemberForm`, `ContactGiven`, `ContactVerificationController` | `members/add` jen se zaškrtnutou volbou, `contacts/add`, `contacts/verify`; po úpravě kontaktu nic, `ContactGiven` se ale ozve i tam |
| oznámení o přijetí, odmítnutí a ukončení členství | `ApplicantApproved`, `ApplicantRefused`, `MembershipEnded` | `activate_special_notice`, `Notifications_Controller::notify` |
| přepočet přesměrování po přijetí, konci, obnovení a úpravě členství a po změně adresy nebo zámku | události členství, `MemberRestored` a `MemberUpdated` | `reactivate_messages` |
| upozornění jednomu členovi a hromadně z výpisu | `MemberPolicy::createNotification`, `MemberTable` | `notifications/member`, `notifications/members` |
| e-mail a SMS z kontaktu člena a uživatele | `ContactPolicy::sendEmail`, `sendSms` | `email/send`, `sms/send` |
| bílé listiny člena; teď jen stav | `MemberPolicy::viewWhitelists` | `members_whitelists/show_by_member` |
| zapnutí přesměrování člena, náhled a zrušení u IP adresy | `MemberPolicy::activateRedirection`, `IpAddressPolicy::previewRedirection`, `cancelRedirection` | `redirect/activate_to_member` a akce v mřížce IP adres |

## Zbytek (5.6)

| co chybí | kde se to doplní | co dělala stará verze |
| --- | --- | --- |
| nahrání loga, textů a přílohy přihlášky; převod starých cest na klíče disku `files` | port nastavení, `docs/documents.md` | `settings/registration_export` |
| role uživatele: odkaz a úprava | `UserPageResource` | `aro_groups/show`, `edit_user` |
| oblíbené stránky a přihlášení uživatele | `MemberPolicy::viewFavouritePages`, `UserPageResource` | `user_favourite_pages`, `login_logs` |
| globální hledání | zatím neexistuje | `search` |

## S každou agendou

| co | kde |
| --- | --- |
| položka menu (menu drží frontend, `GET navigation` zatím neexistuje) a její počet | frontend, `NavigationCounts` |
| archivace modelu, který ji má mít | `docs/deleting.md` |
| mapování uložených filtrů jejích výpisů | `docs/tables.md`, Uložené pohledy |
| sloupce a hodnoty výčtů `enterprise` | `docs/schema-baseline/rules.py` |
| cíl odkazů a akcí ve frontendu | `components/_core/shared/actions/routes.ts` |
