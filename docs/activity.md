# Auditní záznam

Kdo co kdy změnil, v tabulce `activity_log` (`spatie/laravel-activitylog`,
model `App\Models\Activity`). Nahradil starou tabulku `logs` (F4.17).

## Co se zapisuje

- Model, jehož změny se zapisují, používá `App\Models\Concerns\Audited`;
  model s archivem ho má přes `Archives`. Port agendy ho zapne u každého
  svého modelu kromě financí (rozhodnuto v F4.17: finance mají vlastní
  historii pohybů).
- Přepočet stržených příspěvků (`RecalculateFees`) srážky maže natrvalo,
  proto zapíše `updated` ke kreditnímu účtu: zůstatek před a po a
  v `properties.deductions` zrušené i nové srážky (`LogRecalculation`).
- Jeden zápis = jeden záznam s událostí `created`, `updated`, `archived`,
  `restored` nebo `deleted` (trvalé smazání). `attribute_changes` nese
  `attributes` (nové hodnoty) a u změny `old`; jen změněná pole, uložení
  beze změny nezapíše nic. `deleted` nese v `old` celý řádek,
  jen u uživatele a člena se hodnoty hned vymažou (viz Úklid a zapomenutí).
- Archivace (`Archivable::archive($note)`, přes `ArchiveRecord`) zapíše
  `archived` s `deleted_at` a poznámku v `properties.note`. Záznam sám
  drží jen `deleted_at`; kdo a proč je v logu (`docs/deleting.md`).
- Skryté a tajné sloupce (`$hidden`, šifrované casty, `password`,
  `application_password`, `remember_token`, `password_request`, `token`,
  `notification_token`) mají v záznamu `null`
  a jejich jména v `properties.concealed`: ví se, že se změnily, ne na co.
- Bez přihlášeného uživatele se nezapisuje nic (`WriteActivity`): seedy,
  migrace, příkazy. Akce bez požadavku, která zápis potřebuje, ho obalí
  `CauserResolver::withCauser($user, ...)`.
- Záznamy jednoho požadavku sdílí `properties.request` (UUID).
- IP adresa a prohlížeč se neukládají.
- Typ záznamu a autora je jméno tabulky (`subject_type = 'vlans'`):
  morph mapa `App\Support\Database\MorphMap` je vynucená, nový model do ní
  patří (hlídá `MorphMapTest`).

## Zápis a log patří k sobě

- Zápis, který jde do logu, běží v transakci (doménová akce): selže-li
  záznam, změna se vrátí. Trvalé smazání jde přes `DeleteRecord`.
- Hromadný `update()` nebo `delete()` přes query builder události modelu
  nespustí a do logu nic nezapíše. U tabulky s `Audited` se proto píše
  přes modely (`->get()->each->update(...)`, jako `SaveTableView`).
  Hromadný zápis bez modelů smí jen tabulka bez `Audited`.

## Úklid a zapomenutí

- `freenetis:activity:prune` maže záznamy starší než nastavení
  `activity_log_keep_days` (výchozí 365, 0 a méně = nemazat nic); běží
  denně v plánovači. Příkaz balíčku `activitylog:clean` se drží téhož
  nastavení, jeho `--days` i `clean_after_days` se nepoužijí. Poslední `archived` záznamu, který je pořád
  v archivu, zůstává, aby archiv věděl kdo a proč.
- Trvale smazaný uživatel zmizí z autorů (`causer` = `null`), u trvale
  smazaného uživatele nebo člena se vymažou i hodnoty a poznámky jeho
  záznamů (`ForgetPerson`), i záznamu o samotném smazání, jeho SSH klíčů
  (i dřív smazaných) a kontaktů, které zaniknou s ním. Kontakt, který mu
  někdo smazal dřív, už v logu s osobou spojený není. Člen vezme s sebou své uživatele a uživatel
  své uložené pohledy, které databáze smaže kaskádou. `ForgetPerson`
  běží před smazáním, proto osobu maže natrvalo jen `DeleteRecord`
  (v transakci): smazání, které selže, ji nesmí nechat zapomenutou.

## Převod

Řádky staré `logs` převede import (`ActivityConversion`, krok
`@activity`): akce 1, 2 a 3 na `created`, `deleted`, `updated`, hodnoty do
`attributes` bez tajných polí. Stará verze ukládala jen nové hodnoty,
proto převedené změny nemají `old`.

Hodnota, kterou stará verze uložila escapovanou pro HTML, se dekóduje
stejně jako sloupec, do kterého se psala (`EscapedText`), jinak by se
záznam a jeho historie lišily. Tabulky zrušených modulů verdikt nemají
a jejich hodnoty zůstávají, jak jsou.

Stará verze mazala doopravdy a import pokračuje v řadě id za nejvyšším
převedeným, takže id zmizelého záznamu by dostal příští nový. Záznam
logu, jehož předmět v převedených datech není, proto nemá `subject_id`
a staré id nese v `properties.legacy_subject_id`; zmizelý uživatel nebo
člen je anonymní jako po `ForgetPerson` a autor, který v datech není,
zůstane prázdný.

## Čtení

| adresa | co | Policy | právo |
| --- | --- | --- | --- |
| `GET activities` | celý log, výchozí filtr posledních 30 dní | `ActivityPolicy::viewAny` | `logs.view` |
| `GET {zdroj}/{id}/activities` | historie jednoho záznamu | `{Model}Policy::viewHistory` | `view` záznamu a `logs.view` |

- Výpis `ActivityTable` jmenuje změněná pole; staré a nové hodnoty
  a poznámku přidá (`changed`, `note`) jen u záznamu, jehož historii
  čtenář smí číst: agenda má `History` a Policy záznamu dovolí
  `viewHistory` (`ReadableHistories`, jeden dotaz na každý typ záznamu
  na stránce). Samotné `logs.view` záznam neotevře; stará verze se na
  právo k záznamu neptala. Trvale smazaný záznam nemá koho se zeptat,
  jeho hodnoty se neukazují. Typ záznamu ukazuje a filtruje jménem
  (`activities.subjects`), nový model do překladu patří.
- Historie záznamu ukazuje staré a nové hodnoty jen u polí, která
  vyjmenuje třída `App\Http\History\{Model}History` (popisek a podoba
  hodnoty); `Histories` ji najde podle typu. Pole, které čtenář na
  detailu nevidí, do ní nepatří.
- Detail říká v `sections.activities`, zda čtenář historii smí otevřít.
- Historie člena (`members/{member}/activities`) obsahuje i změny jeho
  vztahů k provozovatelům; sloupec `subject` říká, čeho se změna týká
  (`ActivityOverview::of($member, ...$affiliations)`).
- Vzorem je VLAN: `VlanHistory`, `VlanActivityTable`,
  `VlanActivityController`.

## Čas poslední změny

Hlavička detailu člena a uživatele říká každému, kdo detail otevře, kdy se
záznam naposled změnil (`last_changed_at`, `App\Domain\Activity\Queries\LastChange`);
kdo změnu udělal a co, vidí jen čtenář historie. Změna starší než 30 dní
je `null`, protože déle stará verze log nedržela. Ke členovi patří i změny
jeho vztahů k provozovatelům.

## Co zatím není

- Vypnutí zápisu pro jednotlivé agendy: zatím se zapisuje vše, vypínání
  může přijít později.
- Čas poslední změny u zařízení, podsítě, IP adresy a rozhraní: stará
  verze ho má a přijde s jejich portem. VLAN ho neměl; jeho historie
  začíná poslední změnou.
- Co uživatel sám udělal: `users/{user}/activities` ukazuje, co se stalo
  s ním a jeho SSH klíči, ne jeho činnost; tu najde filtr výpisu
  `activities`.
