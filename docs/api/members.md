# Členská stránka (`/app/v1/members/{member}` a její části)

Referenční řez nové vrstvy: podle něj se píšou ostatní agendy. Pravidla
jsou v `CLAUDE.md`, `docs/tables.md` a `docs/forms.md`; tady je, jak je
naplňuje jedna stránka a kde co leží.

## Adresy

Každá část stránky má vlastní adresu, načítá se zvlášť a chyba jedné
neshodí ostatní.

| adresa | controller | autorizace (`MemberPolicy`) |
| --- | --- | --- |
| `GET members` | `MemberController@index` (`MemberTable`) | `viewAny` |
| `GET members/applicants` | `MemberApplicantController@index` (`MemberApplicantTable`) | `viewAny` |
| `GET members/create`, `POST members` | `MemberController@create`, `store` (`NewMemberForm`, `CreateMember`) | `create` |
| `GET ares-subjects` | `AresSubjectController@show` | `lookUpSubject` |
| `GET operators/{operator}/sequence-number` | `OperatorSequenceNumberController@show` | `create` |
| `GET affiliations/{affiliation}/sequence-number` | `SequenceNumberController@show` | `AffiliationPolicy::readNextSequenceNumber`: kdo číslo mění, nebo s ním přijímá žadatele |
| `GET members/{member}` | `MemberController@show` | `view` |
| `GET affiliations/{affiliation}/account` | `AffiliationAccountController@show` | `AffiliationPolicy::viewAccount` — modul Finance |
| `GET members/{member}/users` | `MemberUserController@index` | `view` |
| `GET members/{member}/contacts` | `MemberContactController@index` | `view` |
| `GET members/{member}/activities` | `MemberActivityController@index` | `viewHistory` — historie člena i jeho vztahů |
| `GET members/{member}/notification-settings/edit`, `PUT …/notification-settings` | `NotificationSettingsController` | `editNotificationSettings` |
| `GET members/{member}/affiliations/create`, `POST …/affiliations` | `MemberAffiliationController` | `createAffiliation` |
| `PUT members/{member}/restoration`, `DELETE members/{member}/permanently` | `MemberRestorationController`, `MemberDeletionController` | `restore`, `forceDelete` |
| `GET affiliations/{affiliation}/approval/create`, `POST …/approval` | `AffiliationApprovalController` | `AffiliationPolicy::approveApplicant` |
| `GET affiliations/{affiliation}/refusal/create`, `POST …/refusal` | `AffiliationRefusalController` | `AffiliationPolicy::refuseApplicant` |
| `GET affiliations/{affiliation}/termination/create`, `POST …/termination` | `AffiliationTerminationController` | `AffiliationPolicy::endMembership` |
| `GET affiliations/{affiliation}/registration-export?format=pdf\|html` | `RegistrationExportController@show` | `AffiliationPolicy::viewRegistrationExport` — soubor, ne JSON (`docs/documents.md`) |
| `GET affiliations/{affiliation}/reinstatement/create`, `POST …/reinstatement` | `AffiliationReinstatementController` | `AffiliationPolicy::restoreMembership` |
| `GET approvals/create`, `POST approvals` | `ApprovalController` | `approveSeveral`, pak `approveAmongOthers` u každého, kdo je ještě žadatel |
| `GET registrations/edit`, `PUT registrations` | `RegistrationController` | `markRegistration` u každého vybraného |
| `GET members/{member}/tickets` | `MemberTicketController@index` | `viewTickets` — právo na tikety a modul |
| `GET members/{member}/membership-interrupts` | `MemberInterruptController@index` | `viewMembershipInterrupts` — modul; zájemce přerušení nemá |
| `GET members/{member}/ip-addresses` | `MemberIpAddressController@index` | `viewIpAddresses` — modul Přesměrování |

Čtenář bez práva dostane 403. Čtenář s právem na část, kterou instalace
nevede (vypnutý modul) nebo která pro tohoto člena neexistuje, dostane 404.
To pravidlo platí pro části stránky, tedy pro adresy. Brány odkazů
a tlačítek (`viewTransfers`, `usePaymentCalculator`, `createAccountComment`
a další) odpovídají u člena, pro kterého cíl neexistuje — provozovatel, člen
bez kreditního účtu —, prostým odmítnutím: odkaz se jen nenabídne.

## Výpis všech členů (`GET members`)

`MemberTable` čte `MembersOverview` a kreslí ho stránka frontendu
`members/show_all`. Proti staré verzi:

- Sloupec i jeho filtr za právem, modulem nebo nastavením se čtenáři bez
  nich nedeklarují a klíč v řádku chybí: zůstatek, variabilní symbol
  a vstupní příspěvek (Finance), přesměrování (`redirection_enabled`),
  bílá listina (Upozornění), pořadové číslo
  (`member_sequence_numbers_enabled`), data vstupu a vystoupení,
  komentář, IČ a DIČ (vlastní práva — ve výpisu jen s právem „všechny",
  právo „vlastní" je neotevře).
- O modulu a nastavení rozhoduje `MemberPolicy` (`viewAnyBalance`,
  `viewAnyWhitelistState`, `viewAnyRedirection`, `viewAnySequenceNumber`,
  `viewAnyMembershipInterrupt`, `viewAnyCloud`); tabulka se jen ptá.
- Filtry mimo sloupce: přerušení členství, oblast (`networks_enabled`),
  přihlašovací jméno a kdo člena přidal (obojí právo na uživatele) a „bývalý
  člen déle než N let" (`filter[former_past_limit][is][0]=1`, jen s `deleteAny`
  — totéž, co počítá `navigation/counts` jako `former_members`).
- Filtry se skládají z podmínek jako ve staré verzi (pole, operace,
  hodnota; totéž pole vícekrát; vše platí zároveň). Proti ní chybí
  vypnutí podmínky bez jejího smazání a našeptávání variabilního symbolu
  a přihlašovacího jména (jeden řádek jich má víc); „je" u textu
  nehledí na velikost písmen, ale na diakritiku ano.
- Ulice je textový filtr a město výběr z názvů měst, ve kterých členové
  bydlí.
- U zůstatku jde `account_comment` (komentáře k účtu); odkaz na přidání
  komentáře přibude s jeho cílem.
- Nepřenáší se: skrytí tabulky při prvním otevření, filtr a tlačítko
  samoregistrace, export, hromadná upozornění a řádková akce „převody" —
  přibudou se svými cíli. Režim úprav přihlášek nahradila akce nad
  vybranými řádky.

## Registrovaní žadatelé (`GET members/applicants`)

`MemberApplicantTable` čte `ApplicantsOverview`, který zúží členy na typ
zájemce uvnitř odvozené tabulky, takže ho žádný filtr ani pohled
nerozšíří. Kreslí ho stránka frontendu `members/applicants`. Sloupce
a filtry jako ve staré verzi; čas registrace jde ven jako okamžik ISO 8601,
komentář celý. Přijetí (jednotlivé i hromadné) a odmítnutí popisuje
`docs/operators.md`. Nepřenáší se samoregistrace nového zájemce.

## Přidání člena (`GET members/create`, `POST members`)

`NewMemberForm` skládá pole z tříd, které používá i úprava
(`MemberAddresses`, `SequenceFields`) a uživatelé (`UserFields`,
`ContactFields`). `CreateMember` v jedné transakci založí adresy, člena,
hlavního uživatele s kontakty a rolí a vztah k provozovateli s kreditním
účtem (`OpenAffiliation`).

- Organizace bez provozovatele nemá vztah, účet ani roli; víc
  provozovatelů se nejdřív vybírá (`docs/forms.md`, Komu nový záznam patří).
- Role nového člena je nastavení `member_role_id`; stará verze dávala pevně
  skupinu 22 a převod ji do nastavení přenese. Nula nebo smazaná role
  znamená člena bez role.
- Kreditní účet vzniká i bez modulu Finance, variabilní symbol jen s ním.
- Vygenerované heslo je v odpovědi jednou (`meta.one_time_password`).
- Datum narození se nepředvyplňuje; stará verze dávala dnešek.

## Základ stránky

`MemberResource`: totožnost, osoby (`main_user`, `added_by`), adresy
a `affiliations` — vztahy k provozovatelům (`AffiliationResource`), hlavní
první. Pravidla vztahů a kdy odpověď nese `operator`, říká
`docs/operators.md`. Provozovatel sám má `is_operator` a vztahy prázdné.

- Pole za vlastním právem (`entrance_date`, `leaving_date`, `comment`,
  `organization_identifier`, `vat_organization_identifier`, převody
  členství, aplikační heslo a komentář uživatele) v odpovědi **chybí**,
  když ho čtenář nemá.
- `sections` říká, které další části stránka pro čtenáře má; účet má
  `sections` svého vztahu. Každý klíč
  odpovídá týmž voláním Policy, které hlídá adresu té části, takže se
  nemohou rozejít.
- `actions` a `meta.actions` nesou akce člena (`MemberActions`),
  `affiliations[].actions` a `meta.affiliation_actions` akce vztahu
  (`AffiliationActions`). Stránka je má v jedné nabídce „Akce“ se
  sekcemi (`docs/tables.md`); u člena s více vztahy nese akce vztahu jméno
  provozovatele. Kdo čeká na přijetí, má nahoře pruh s přijetím
  a odmítnutím. Akce se deklaruje, až když její cíl v tomhle
  backendu existuje; rozhodnutí všech akcí staré stránky už jsou v Policy.
- `archived` nese archivovaný člen. Tikety, přerušení, IP adresy a účet
  jeho stránka do obnovení nemá, adresy jeho vztahů odpoví 404.

- `contacts` je telefon a e-mail, na kterých je člen k zastižení
  (`MainContacts`): nejstarší kontakt hlavního uživatele, a když ho nemá,
  kohokoli dalšího; `others` je počet zbylých kontaktů hlavního uživatele.
  Vidí je každý, kdo smí stránku otevřít; stará verze ukazovala jen
  kontakty hlavního uživatele.
- `last_changed_at` popisuje `docs/activity.md`; `affiliations[].ends_on` je
  naplánovaný poslední den, jen s právem na datum vystoupení.
- U zákazníka se akce vztahu jmenují „Ukončit vztah" a „Obnovit vztah"
  (`end_relation`, `restore_relation`).
- Export přihlášky je dokument vztahu: hlavička, účet a variabilní symboly jsou
  toho provozovatele, ke kterému přihláška patří. Má ho i žadatel a bývalý
  člen, zákazník ne.
- Záložka „Zařízení" člena staré verze přijde s agendou zařízení.

## Finance

`AffiliationAccountResource`: vstupní příspěvek, splátka dluhu a kreditní účet
(zůstatek, zaplaceno na vstupní příspěvek, variabilní symboly, poznámky).
Vztah bez účtu má `account: null`.

## Výpisy

Každý výpis je třída v `app/Http/Tables/Members/` a tenký controller,
který ji postaví pro čtenáře a člena:

| výpis | tabulka | zvláštnost |
| --- | --- | --- |
| uživatelé | `MemberUserTable` | čte `UsersOverview`; celé jméno v jednom sloupci jako ve výpisu všech uživatelů, druh uživatele je štítek z výčtu `UserKind` |
| kontakty | `MemberContactTable` | kontakty hlavního uživatele i s jejich akcemi (`ContactSchema`, `docs/api/users.md`); hodnotu kreslí vlastní buňka frontendu (předvolba + číslo) |
| tikety | `MemberTicketTable` | filtry stavu (i záporný), priority a data založení |
| přerušení | `MemberInterruptTable` | data jsou na poplatku, kterým je přerušení vedeno; podle nich se neřadí |
| IP adresy | `MemberIpAddressTable` | přesměrování kreslí vlastní buňka; stav bílé listiny je v `meta.summary` |

Řádky nesou `actions` (zatím prázdné). Práva k řádkům jsou v Policy jejich
modelů: `ContactPolicy`, `TicketPolicy`, `MembershipInterruptPolicy`,
`IpAddressPolicy`; co se ptá s členem, je v `MemberPolicy`.

## Co se proti staré verzi liší

- Vypnutý modul neodpovídá větou, ale tím, že část stránky není (`sections`)
  a její adresa dá 404.
- Přerušení členství se nenabízí u zájemce (stará verze mřížku taky skrývá).
- Úpravu člena Policy odmítne u bývalého člena; stará verze jen skryla
  odkaz a formulář pustila.
- Tlačítka a odkazy stránky se vrátí s porty svých cílů.
- Odkazy na provoz člena (`ulogd`) nejsou: modul `ulogd` se s přepisem
  ruší a v `Module` není; oprávnění `ulogd.*` v katalogu zůstala jen
  kvůli převodu rolí ze staré verze a žádná Policy se na ně neptá.
- Platební kalkulačku Policy nabídne jen tomu, kdo smí vidět převody účtu
  (to žádá její cíl); stará stránka odkaz kreslila každému a cíl pak odmítl.
- Export přihlášky jsou dvě akce (PDF a HTML) místo okna s volbou formátu.
  Vypíše všechny podsítě člena (stará verze jednu náhodnou), první e-mail
  hlavního uživatele (stará ho od roku 2020 nechávala prázdný) a přiloží PDF
  z nastavení (stará skončila chybou). Obrázky vložené do textů z nastavení
  v dokumentu nejsou, logo má vlastní nastavení.
- Smazání bývalého člena se nenabízí: ve staré verzi skončilo chybou
  a jeho pravidlo zůstává v `MemberPolicy::delete`.

## Než něco zahodíš

Pole, které stránka nečte, **není** pole, které nikdo nepoužívá. Kromě
`develop-frontend`, ze které se portuje, žije v legacy repozitáři větev
`enterprise` — velmi odlišná část, která se jednou bude slučovat do
Laravelu. Takže než se pole vyhodí z resource nebo z modelu:

```bash
git grep -n '<jméno>' origin/enterprise -- application
git grep -n '<jméno>' origin/develop -- application
```

Dvě věci se tím chytily zrovna tady. `sequence_number` stará verze
nekreslí na detailu jako řádek, ale skládá z něj jméno člena všude, kde se
jméno skládá (`models/member.php:133`), a nový výpis členů na něj má
sloupec. `applicant_connected_from` bylo na staré stránce za modulem
samoregistrace, který se ruší — jenže v `enterprise` ho zapisuje
`controllers/devices.php:1610`, když se zájemci zřizuje zařízení, takže to
pole modul přežívá. Obojí se vrátilo. `external_type` je naproti tomu
`@property` v docblocku a nic víc, v žádné větvi — to padlo právem.

**Co `enterprise` má na členské stránce navíc** a co nová vrstva zatím
neumí vůbec: `import_id`, kód OKU, číselná řada a pořadové číslo, smlouvy,
rodné číslo, specifické symboly, fakturační část (řada pro faktury, bankovní
účet) a VoIP. Až se větve budou slučovat, všechno tohle potřebuje svoje
akce a svoje pole — tvar na to stačí, ale počítá se s tím, že těch
klíčů přibude.

## Verze

Backend a frontend se nasazují jako pár a kontrola dvojice v `/version`
porovnává jedno číslo, `App\Support\Version\AppContract`. Frontend pod
ním ve `schema.lock.json` vede otisk schémat obou vrstev, takže změna tvaru
nové vrstvy číslo zvedne stejně jako změna staré obálky. Schémata staré
obálky v `tests/Contract/schema/` (mimo `app/`) zanikají s ní.
