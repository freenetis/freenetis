# Členská stránka (`/app/v1/members/{member}` a její výpisy)

> **Zastaralé, nepiš podle něj.** Soubor popisuje členskou stránku, jak
> je napsaná dnes, před úkolem F4.10. Proti `CLAUDE.md` v něm neplatí:
> `abilities`, `meta.fields`, modul v middleware a autorizace čtení
> v requestu. Přepíše se v F4.10.

## Co kam patří

| rozhodnutí | kde se dělá |
| --- | --- |
| smí sem čtenář vůbec? | `FormRequest::authorize()` |
| smí vidět tohle pole? | Policy, přes `JsonResource::when()` |
| smí udělat tuhle akci? | `*Abilities`, výsledek cestuje jako `abilities` |
| kam ta akce vede? | **frontend**, backend adresy nestaví |
| co se natáhne z databáze? | controller, jedním `load()` |
| jak se to přečte z databáze? | model — vazba, scope, metoda |

Controller do databáze nesahá: ptá se modelu a předává hotové resource.
V `app/Http` se nepoužívá fasáda `DB` (hlídá `tools/check-conventions.php`).

## Detail

`GET /app/v1/members/{member}` — jeden člen, bez obálky. Vazba záznamu je
route model binding, takže `authorize()` se ptá Policy **se záznamem**;
`members.view.own` tím pádem nejde obejít vynecháním id.

Pole, na které má čtenář zvláštní právo, v odpovědi **chybí** — není tam
`null` ani `false`. Stránka se ptá, jestli klíč dorazil
(`has("comment")`), ne jestli má hodnotu. Takhle jsou chráněné
`entrance_date`, `leaving_date`, `comment`, `organization_identifier`,
`vat_organization_identifier`, `membership_transfer_in` a
`membership_transfer_out`.

Vazby jsou `whenLoaded()`. Co controller nenatáhl, v odpovědi není, a
resource si nemůže sáhnout do databáze sám. Kolik dotazů detail položí,
hlídá test se stropem.

```jsonc
{
  "data": {
    "id": 5,
    "name": "Novákovi",
    "type": 2,                    // řádek číselníku, ne výčet
    "type_name": "Řádný člen",    // přeložený, podle `?lang`
    "is_association": false,      // příznaky, na kterých stránka větví,
    "is_former": false,           // aby nemusela znát čísla typů
    "is_applicant": false,
    "interrupted": false,
    "ending_after_interrupt": false,
    "main_user": { "id": 5, "abilities": { "edit": true, "…": false } },
    "added_by": { "id": 3 },
    "address_point": { "street": "…", "latitude": 49.2, "…": null },
    "domicile": null,
    "credit_account": { "id": 12, "balance": "1500.00", "…": null },
    "abilities": { "update": true, "approve_applicant": false, "…": false },
    "sections": { "users": true, "tickets": false, "…": true }
  }
}
```

`abilities` je **úplný**: každá akce, kterou stránka umí nabídnout, má svůj
klíč, i když je `false`. Stránka tak nemusí nic dopočítávat z práv — a
`sections` jí řekne, které záložky vůbec existují, dřív než se na kterýkoli
výpis zeptá.

Adresy odkazů nese frontend. Backend je přestal stavět ve chvíli, kdy
přestal vědět, jak stránka vypadá.

## Výpisy

Každý výpis je vlastní endpoint, `GET /app/v1/members/{member}/…`:
`users`, `contacts`, `tickets`, `membership-interrupts`, `ip-addresses`.
Čtou se právem na člena — jsou to části té stránky, ne agendy samy o sobě.

Pořadí dvou otázek je dané: **nejdřív právo, pak modul.** Čtenáři, který
na člena nemá právo, se neříká, které moduly instalace provozuje; věta
„tahle instalace tikety nevede" je odpověď na druhou otázku, ne na první.

```jsonc
{
  "data": [ { "id": 9001, "type": 21, "value": "777111222", "…": null } ],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": {
    "current_page": 1, "last_page": 1, "per_page": 25, "total": 2,
    "fields": [
      { "name": "value", "sortable": true, "searchable": true }
    ],
    "abilities": { "add": true, "edit": true, "delete": false }
  }
}
```

`meta.fields` je **jedna deklarace čtená dvakrát**: staví allow-list, na
který je dotaz omezený (`TableFields`), a říká stránce, které sloupce smí
nabídnout v menu, v šipkách řazení a ve vyhledávání. Pole, které není
sloupec tabulky — přeložené jméno, předvolba z jiné tabulky — se deklaruje
taky, jen není `sortable` ani `searchable`.

Protože stránka kreslí jen to, co v `fields` dorazilo, dá se tudy sloupec
schovat za právo: `fields()` se sestaví podle čtenáře a sloupec, na který
nemá, se nedeklaruje — pak ho nejde ani zobrazit, ani podle něj řadit nebo
hledat. **Žádný z pěti výpisů členské stránky to zatím nedělá**, protože
žádný jejich sloupec za právem není; až takový bude, patří to sem a ne na
stránku.

Filtrování a řazení jde přes `spatie/laravel-query-builder`:
`?filter[search]=…`, `?sort=-create_date`, stránkování `?page=`,
`?per_page=`. Řazení má vždycky deterministický rozpad (druhý sloupec), aby
se řádky mezi stránkami neopakovaly.

`meta.abilities` říká, co se smí s výpisem a jeho řádky dělat. **Jestli se
na akci hodí konkrétní řádek, se tam neptá** — stará verze se na to ptá
řádku samotného (kontakt je telefon, na adrese stojí přesměrování), takže
se na to může zeptat i stránka.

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
`abilities` a svoje pole — tvar na to stačí, ale počítá se s tím, že těch
klíčů přibude.

## Čeho se to netýká

`App\Ui\ContractVersion` a zmrazená schémata v `tests/Contract/schema/`
popisují **obálku `UiView`**, kterou mluví stará frontendová větev
v `Freenetis/frontend`. Nové endpointy obálku nemají — to bylo rozhodnutí —
takže do té verze nepatří a bumpnout ji by znamenalo rozejít se
s produkční větví, která se nemění (hlídá `ContractVersionTest`).

To číslo je ale přetížené: `/version` ho publikuje jako
`app_api.contract` vedle `app_api.current = 'v1'`, a `/app/v1` je právě
ten povrch, na kterém tyhle endpointy žijí (`ServerDescription.php:44`).
**Nová vrstva tedy zatím nemá verzi, podle které by si frontend ověřil, že
s backendem funguje** — dokud obě větve běží vedle sebe, nejde to číslo
použít na obojí. Rozhodnout se to musí, až stará větev skončí; do té doby
je závazný tenhle soubor.
