# FreenetIS 2.0 — pravidla projektu

Přepis informačního systému komunitní sítě z Kohany do Laravelu. Stará verze
běží vedle v `../Freenetis` (větev `develop-frontend`) a čte se z ní při
každém portu. Frontend pro tenhle backend je `../freenetis-frontend-laravel`
(větev `develop-laravel`).

Plán přepisu a slovník: `~/.claude/plans-recovered/sestaven-pl-nu-pro-update-cheeky-kahan.md`
a `GLOSSARY.md` vedle něj — mimo repozitář, jen na stroji zadavatele. **Kde
se plán s tímhle souborem rozchází, platí tenhle soubor** (tvar `/app` se
od napsání plánu dvakrát změnil). Verdikt „portuje se / zahazuje" pro každý
soubor staré verze je v `docs/legacy-audit/`.

## Tři povrchy

| cesta | kdo volá | controllery | tvar odpovědi |
| --- | --- | --- | --- |
| `/app/v1` | náš frontend | `App\Http\Controllers\{Agenda}\` | Resource, popsaný schématem ve frontendu |
| `/api/v1` | externí služby | `App\Http\Controllers\Api\V1\` | vlastní Resources v `Http\Resources\Api\V1\`, zmrazený snímky odpovědí |
| `/machine/v1` | routery, brány, sonda | `App\Http\Controllers\Machine\V1\` | tvar staré verze |

`/app` má **jednu verzi** a backend s frontendem se nasazují **vždy
společně**. Změna tvaru odpovědi je proto párová: úprava Resource tady
a schématu ve frontendu pod stejným ID úkolu.

`Api\` znamená externí API. Controller pro frontend tam nepatří, i když
vrací JSON. Resource pro `/app` se s `/api` nesdílí: změna stránky nesmí
rozbít cizího klienta.

## Tok požadavku na `/app/v1`

| krok | kde | odpověď při neúspěchu |
| --- | --- | --- |
| jazyk z `Accept-Language` (nebo `?lang=`) | `SetLocale`, globální | — |
| session, CSRF u zápisu | skupina `web` | 419 |
| přihlášení | `auth` | 401 |
| vazba záznamu z adresy | route model binding | 404 |
| **čtení:** právo a modul | `->can('view', 'member')` na routě → Policy | 403, 404 |
| **zápis:** právo a modul, pak pravidla | `FormRequest::authorize()` → Policy, `rules()` | 403, 404, 422 |
| práce | controller, případně doménová akce | — |
| odpověď | Resource | — |

O právu i o modulu rozhoduje Policy, a v tomhle pořadí: čtenář bez
práva dostane 403 a nedozví se, které moduly instalace provozuje; čtenář
s právem na věc vypnutého modulu dostane 404.

## Routy a controllery

- Adresy jsou RESTové, podstatná jména v množném čísle, kebab-case:
  `members/{member}`, `members/{member}/membership-interrupts`.
- Routy zdroje se píšou po jedné, aby každá nesla svou autorizaci
  (`Route::resource()` neumí `->can()` na jednotlivou akci):

  ```php
  Route::get('vlans', [VlanController::class, 'index'])->can('viewAny', Vlan::class);
  Route::get('vlans/create', [VlanController::class, 'create'])->can('create', Vlan::class);
  Route::post('vlans', [VlanController::class, 'store']);
  Route::get('vlans/{vlan}', [VlanController::class, 'show'])->can('view', 'vlan');
  Route::get('vlans/{vlan}/edit', [VlanController::class, 'edit'])->can('update', 'vlan');
  Route::put('vlans/{vlan}', [VlanController::class, 'update']);
  Route::delete('vlans/{vlan}', [VlanController::class, 'destroy']);
  ```

  `store`, `update` a `destroy` autorizuje jejich FormRequest (`destroy`
  přes `ArchiveRequest`, nese poznámku). Zápis bez vstupu autorizuje
  routa. `create` a `edit` vrací popis formuláře.
- Controller má jen akce zdroje: `index`, `create`, `store`, `show`, `edit`,
  `update`, `destroy`. Jiná operace je vlastní zdroj s vlastním
  controllerem: ukončení členství je `POST members/{member}/membership-end`
  → `MembershipEndController@store`.
- Výpis, který patří záznamu, je vnořený zdroj s vlastním controllerem
  (`MemberTicketController@index`) a čte se právem na rodiče.
- **Každá routa nese rozhodnutí o autorizaci**: `->can()`, FormRequest
  s `authorize()`, nebo `->withoutAuthorization('důvod')`. Hlídá
  `RouteAuthorizationTest`.
- Přihlášený uživatel přichází parametrem `#[CurrentUser] User $user`.
- Controller říká, co se načte (`$member->load([...])`), a předá model
  Resource. Smí volat relace, scopes a `create`/`update`/`delete` nad
  modelem s `$request->validated()`. Fasáda `DB` a syrové SQL patří do
  třídy dotazu.

## Autorizace a akce

- Jméno oprávnění (`'members.fees.view'`) se píše **jen v Policy**. Všude
  jinde se ptá metoda Policy: `$user->can('viewFees', $member)`.
- Policy rozhoduje celé: oprávnění, vlastní/cizí záznam, stav záznamu
  i modul (`Modules` si vezme konstruktorem). Nejdřív oprávnění, pak modul:

  ```php
  public function viewFees(User $user, Member $member): Response
  {
      if (! $this->allows($user, 'members.fees.view', 'members.fees.view.own', $member)) {
          return Response::deny();
      }

      return $this->modules->enabled(Module::Finance)
          ? Response::allow()
          : Response::denyAsNotFound();
  }
  ```

- **Co se smí dělat, říká backend.** Odpověď nese akce, které čtenář smí
  (jméno, popisek, klíč ikony, druh a adresu); frontend je jen nakreslí
  a z oprávnění ani ze stavu záznamu nic neodvozuje. Každá akce stojí na
  metodě Policy. Tvar je v `docs/tables.md`, oddíl Akce.
- Co není akce — které části stránka má — říká `sections`.
- Pole za zvláštním právem je v Resource přes `$this->when($user->can(...))`
  a bez práva v odpovědi **chybí** (ne `null`, ne `false`).

## Čtení

- Výchozí cesta: relace a scope na modelu.
- Třída dotazu v `app/Domain/{Agenda}/Queries/` jen pro výpis, který
  potřebuje spojení nebo agregace, jež relace a scope neunesou
  (`MembersOverview`).
- Výpis je stránkovaná kolekce `{data, links, meta}` popsaná třídou
  tabulky v `app/Http/Tables/{Agenda}/`: sloupce s typem a popiskem,
  filtry, akce, stránkování, mobilní karta. Z téže deklarace vzniká dotaz
  pro `spatie/laravel-query-builder` i `meta` pro stránku.
  **Než napíšeš nebo změníš výpis nebo akci, přečti `docs/tables.md`.**
- Vazby v Resource jsou `whenLoaded()`. Počet dotazů detailu hlídá test se
  stropem.

## Detail záznamu

- Jak detail vypadá, určuje frontend: rozložení i popisky jsou jeho.
  Backend posílá data a akce (`data.actions`, `meta.actions`).
- **Každá část stránky má vlastní adresu** a načítá se samostatně:
  `GET members/{member}` nese jen základ, `GET members/{member}/fees`,
  `…/contacts` další části. Chyba jedné části nesmí shodit ostatní.
- Které části čtenář smí, říká `sections` v základu; o právu na část
  rozhoduje její vlastní routa.

## Navigace

`GET navigation` vrací menu čtenáře: položky, které smí (rozhoduje
Policy), s přeloženým popiskem, klíčem ikony a cílem (`to`). Odpověď nese
`ETag` a mění se jen se změnou práv, modulů nebo jazyka; počty u položek
(neschválení členové) mají vlastní adresu `GET navigation/counts`, aby
jejich změna menu nepřekreslovala.

## Souběžná úprava

Popis formuláře pro úpravu nese `meta.version` — klíčovaný otisk uložených
hodnot všech polí formuláře, zamčených i skrytých. `update` ho dostane zpět
v hlavičce `If-Match` (bez ní 428); když se záznam mezitím změnil, odpoví
412 s formulářem, jak je uložený teď, a nic neuloží. Hlídá to `ReadsForm`
po autorizaci a před validací. Stará verze tohle nehlídá; je to nové
chování. Podrobně `docs/forms.md`, Souběžná úprava.

## Auditní záznam

Každý model agendy kromě financí zapisuje své změny (`Audited`; model
s archivem ho má přes `Archives`) a stojí v morph mapě
`App\Support\Database\MorphMap` pod jménem své tabulky. Zápis běží
v transakci doménové akce; tabulka s `Audited` se nepíše hromadným
`update()`/`delete()` query builderu, ten do logu nic nezapíše. Detail
s historií ji deklaruje v `sections.activities` a hodnoty ukáže jen u polí
z `App\Http\History\{Model}History`. **Než přidáš model nebo historii,
přečti `docs/activity.md`.**

## Archivace a mazání

Dvě různé věci, v kódu i v textech pro uživatele:

- **Archivace** je měkké smazání (`SoftDeletes`, `deleted_at`). V celé
  aplikaci se jí tak říká: tlačítko „Archivovat“, hláška „archivováno“,
  výpis „archivované“, návrat „Obnovit“. Slovo „smazat“ se pro ni
  v textech nepoužívá. Je to výchozí způsob, jak záznam zmizí z očí,
  člena nevyjímaje.
- **Smazání** je skutečné, nevratné odstranění řádku. Smí ho jen někteří
  uživatelé, na vlastní právo, oddělené od práva archivovat.

V Policy jsou to metody `delete` (archivace; jméno drží Laravel:
`destroy` a `SoftDeletes`), `viewTrashed`, `restore` a `forceDelete`
(skutečné smazání, jen z archivu); akce se jmenují `archive`, `restore`
a `delete`. **Než začneš mazat nebo archivovat, přečti
`docs/deleting.md`** — způsob každého modelu, práva, jedinečné hodnoty
a co musí port agendy pohlídat. Vzorem je VLAN.

Měkké mazání je výchozí: model, jehož záznamy má smysl vracet, nese
`SoftDeletes`. Výjimkou jsou záznamy, jejichž smazání má něco uvolnit
(`ip_addresses`), a finance, kde mazání zakazuje Policy. Smazané záznamy
ukáže výpis jen čtenáři s právem (`viewTrashed`), obnovuje `restore`;
podrobnosti v `docs/tables.md`. Jedinečnost se u měkce mazaných tabulek
hlídá částečným indexem (`WHERE deleted_at IS NULL`) a pravidlem
`Rule::unique(...)->withoutTrashed()`.

## Tenanti

Data patří **tenantu** a každý požadavek běží v kontextu tenanta
(`App\Support\Tenancy\Tenancy`). **Než přidáš tabulku, model, routu,
příkaz nebo úlohu ve frontě, přečti `docs/tenants.md`.** Co platí vždy:

- Tabulka dat má `tenant_id` a model `BelongsToTenant`; společný číselník
  nebo globální tabulka stojí v `rules.py`. Jedinečnost dat je
  `(tenant_id, …)`.
- Kontext se mění jen přes `Tenancy` (`within`, `among`, `about`,
  `installation`, `everywhere`), nikdy ručně přes tým spatie nebo
  `set_config`.
- **Každý zápis běží v právě jednom tenantu.** Routa nad záznamem běží
  v jeho tenantu sama (`NarrowTenants`); nový záznam ve „Vše“ víc tenantů
  je 409, dokud čtenář tenanta nevybere (`choose_tenant` formuláře).
  Routa, která nový záznam ukládá, nese stejné `can:` jako jeho formulář.
- Ve „Vše“ platí třídní právo a modul jen, když platí ve všech čtených
  tenantech; co se jen nabízí (nový záznam), stačí v jednom
  (`Tenancy::inAny`).
- V textech pro uživatele je tenant vždy **organizace** a „Vše“ jsou
  „Všechny organizace“; „tenant“ zůstává v kódu, příkazech a dokumentaci.
- Výpis ve „Vše“ víc tenantů dostane sloupec a filtr „Organizace“ od
  tabulkového rámce; tabulka je nedeklaruje.
- Hledání, počty a nástěnka běží v kontextu tenanta; ve „Vše“ přes čtené
  tenanty, každý podle práv čtenáře v něm.
- Aplikace se připojuje rolí, kterou drží řádková pravidla PostgreSQL;
  migrace, převod, záloha a příkazy instalace jdou spojením `maintenance`.
  Test dat čte a zapisuje jako aplikace v tenantu `$this->tenant`.
- Příkaz nebo plánovaná úloha nad daty prochází tenanty přes `within`;
  úloha ve frontě dostane tenanty svého odeslání sama.

## Provozovatelé

Účty vede **provozovatel** (`operators`), členství a zákaznictví nese
**vztah** subjektu k němu (`affiliations`), ne `members`. **Než sáhneš na
finance, poplatky, členství nebo číselné řady, přečti `docs/operators.md`.**
Tabulka, která patří k účtům, má `operator_id` a `BelongsToOperator`; co je
o členství, visí na `affiliation_id`; co je o osobě a síti, na `member_id`.

## Zápis

- `Store{Model}Request` a `Update{Model}Request`: `authorize()` vrací
  odpověď Policy, `return Gate::inspect('update', $this->route('vlan'));`
  — jen z `Response` vznikne 404 vypnutého modulu, `$user->can()` by z něj
  udělalo 403. Pravidla, hlášky i jména polí čte z třídy formuláře trait
  `ReadsForm`; controller ukládá `$request->values()`.
- Chyba validace je standardní 422 Laravelu, zprávy z `lang/`.
- **Každý zápis odpovídá `App\Http\Resources\WriteAnswer`**: `data.id`
  záznamu (`store` 201), `meta.message` s přeloženou hláškou a
  `meta.warnings`, když se část operace nepovedla. Záznam sám se čte na
  své adrese s jejími právy; kam stránka přejde dál, rozhoduje frontend.
  Víc vrací jen zápis, jehož výsledek frontend hned kreslí: uložený pohled
  (`TableViewResource`) a nová volba výběru (`CreatedOption`). Bez hlášky
  je jen tiché nastavení čtenáře samého: výběr sloupců a výchozí pohled
  (204) a rozložení nástěnky (vrací ho). Přihlášení má svou obálku.
- `destroy` archivuje (maže měkce) každý model se `SoftDeletes`;
  skutečné smazání má vlastní adresu a právo (viz „Archivace a mazání“).
  Co archivaci a smazání brání a co odejde s nimi, říká pro každý model
  `docs/deleting.md`.
- Odmítnutí nese přeložený důvod: 403, 404 a 409 mají tělo `{message}`.
  Překládá je jedno místo, renderer výjimek v `bootstrap/app.php`: obecné
  texty bere z `lang/{jazyk}/errors.php`, vlastní důvod jen tehdy, když ho
  Policy nebo doména výslovně pošle. 404 nikdy nenese jméno modelu. 409
  vyhazuje doména výjimkou `App\Exceptions\Conflict` s přeloženým
  důvodem. Chyba 400 za neznámé řazení nebo filtr je chyba programu, ne
  uživatele, a zůstává anglicky.
- Doménová akce v `app/Domain/{Agenda}/Actions/` (`handle()`) vzniká, když
  má operace víc kroků, transakci, nebo ji volá víc míst. Jediný
  `Model::create()` zůstává v controlleru.
- Doména o HTTP neví: žádný `Request`, `session()`, `auth()`.

## Formuláře

Formulář popisuje backend: skupiny, pole, šířky, pravidla a podmínky mezi
poli. Jedna třída v `app/Http/Forms/{Agenda}/` je zdroj pro `rules()`
i pro popis, který frontend vykreslí.

**Než napíšeš nebo změníš formulář, přečti `docs/forms.md`** — slovník
polí, tvar `meta.groups`, podmínky, opakované řádky, soubory a co se ze
staré knihovny zatím nepřevedlo.

## Tvar hodnot v odpovědi

| hodnota | tvar |
| --- | --- |
| okamžik | ISO 8601 s posunem, `2026-03-01T08:30:00+01:00` |
| datum | `2026-03-01` |
| peníze | řetězec s dvěma desetinnými místy, `"1500.00"` |
| ano/ne | `true` / `false` |
| číselník z tabulky | `type` (id řádku) a `type_name` (přeložený text) |
| výčet | hodnota výčtu a vedle ní `{pole}_name` přeložený |
| klíče | `snake_case` |

Texty pro uživatele překládá backend podle `Accept-Language`; ve
`lang/cs` a `lang/en` má každá agenda vlastní soubor.

## Testy

Testy jsou třídy PHPUnit (`php artisan make:test --phpunit`). **Commit
s novou funkcí a bez testu je nedodělaný.**

| co | čím |
| --- | --- |
| endpoint | feature test: 401, 403, 404, úspěch |
| pole a akce za právem | test, že klíč nebo akce bez práva chybí a s právem je |
| tvar odpovědi | `ContractSchema::assertMatches('{jméno}', …)` proti schématu z frontendu, se čtenářem, který má všechna práva |
| výpis | podle `docs/tables.md`, oddíl Testy výpisu |
| zápis | 422 pro každé pravidlo, které není triviální; záznam v databázi |
| formulář | podle `docs/forms.md`, oddíl Testy formuláře |
| doménová akce, Policy | jednotkový test |
| netriviální výpočet | charakterizační test proti staré verzi na reálných datech, psaný **před** portem |
| volání cizí služby | `Http::fake()`; základní `TestCase` volá `Http::preventStrayRequests()` |

Schémata vznikají ve frontendu (`contract/`) a jejich vygenerovaná podoba
je zkopírovaná v `tests/Contract/schema/`; proti té kopii testy ověřují.
`ContractSchemaTest` kopii porovná s frontendem, na který ukazuje proměnná
`FREENETIS_FRONTEND` (`../freenetis-frontend-laravel`). Nový nebo
přejmenovaný klíč bez úpravy schématu test shodí.

## Port ze staré verze

**Než začneš převádět agendu nebo navrhovat její převod, přečti
`docs/port-playbook.md`** a jeď podle něj. Vždy platí:

- **Žádná funkce staré verze se neztratí.** Co nemá plnou náhradu, je
  i v nové verzi, včetně tlačítek vedle polí. Co čeká na jinou agendu, se
  zapíše do `docs/porting/deferred.md`.
- **Odchylka se nejdřív probere se zadavatelem** — od staré verze i od
  hotového vzoru nového frontendu. Pravidla validace odpovídají staré verzi.
- **Jméno klíče řádku je kontrakt**: ručně psaná stránka ho čte podle jména
  a přejmenovaný nebo chybějící klíč spadne tiše.
- Podmínku staré verze **spusť**, nečti ji jen: některé nikdy nenastanou.
- Než zahodíš pole nebo sloupec, ověř ho i ve větvích `enterprise`
  a `develop` staré verze:
  `git -C ../Freenetis grep -n '<jméno>' origin/enterprise -- application`.
- Soustavná, schválená odchylka: kde stará verze jen schovala odkaz, nová
  Policy odmítne i požadavek. Jak převést kontrolu práva, je
  v `docs/porting/permissions.md`.
- Text z databáze je prostý, HTML nese jen pár sloupců. **Než vypíšeš text
  převedené agendy, přečti `docs/porting/plain-text.md`.**
- `db_upgrades/` se nepřehrává; jeho `before`/`after` callbacky se čtou
  kvůli backfill logice.

## Události a zprávy

Doménová akce ohlásí, co se stalo, událostí z `app/Domain/{Agenda}/Events/`;
zprávu, e-mail ani přepočet přesměrování sama nespouští. **Než napíšeš akci,
která mění stav záznamu, nebo cokoli, co někoho upozorní, přečti
`docs/events.md`.**

## Volání cizích služeb

Klient cizí služby je jedna třída v `app/Services/{Služba}/`, postavená na
`Http::` s `timeout()` a `retry()`, a vrací typovaný objekt. Adresy a klíče
dané nasazením jsou v `config/services.php`; co mění správce za běhu, je
v `Settings`.

## Dokumenty a PDF

**Než napíšeš nebo změníš dokument k tisku, PDF nebo cokoli, co vkládá HTML
z nastavení, přečti `docs/documents.md`.**

## Co pravidla zatím neřeší

Export výpisů, součty a seskupování ve výpisech, komentáře a přílohy,
notifikace a jejich pravidla (co je rozhodnuto, je v `docs/events.md`),
`/api/v1` a `/machine/v1`. Když na některé narazíš, navrhni řešení
zadavateli a zapiš ho sem nebo do `docs/` **dřív, než ho napíšeš**.

## Čistota kódu

- Metoda nejvýš 40 řádků (blokuje CI). Soubor nad 300 řádků je upozornění.
- `declare(strict_types=1)`, typy všude, třídy `final`, pokud se z nich
  nedědí.
- **Komentáře a docblocky anglicky.** Komentář je jedna věta o tom, proč
  kód vypadá takhle. Odkaz na místo ve staré verzi (`members.php:1759`)
  patří do zprávy commitu. Soubor, kterého se dotkneš, opouštíš
  s komentáři v tomhle tvaru.
- Docblock nese to, co signatura neunese: tvar pole, generika.

Hlídá to Pint, Larastan na `max`, Rector a `tools/check-conventions.php`;
`composer check` spustí všechno.

## Postup práce, revize a commity

Úkol jde těmito kroky, žádný se nepřeskakuje:

1. **Návrh** bez změny kódu: co se mění a kde, co uvidí uživatel, co je
   k rozhodnutí.
2. **Revize návrhu** čerstvým agentem s čistým kontextem: zadání slovy
   zadavatele, návrh a soubory, bez závěrů autora. Skutečné nálezy se
   zapracují, u ostatních se řekne, proč ne.
3. **Schválení zadavatelem.** Teprve pak se píše kód.
4. **Revize hotového a ověřeného kódu** čerstvým agentem, nejvýš ve dvou
   kolech. Skutečné nálezy se opraví.
   Co patří k ověření UI a kdy je potřeba simulátor iPhonu a iPadu, říká
   `AGENTS.md` frontendu.
5. **Ukázka** v prohlížeči proti tomuhle backendu: co zkusit a co je proti
   staré verzi nové nebo jinak.
6. **Commit po souhlasu zadavatele**, jeden za každou samostatnou část.

- Zpráva je `ÚKOL-ID: anglická věta o tom, co je nově pravda a proč` —
  `F4.10: the member's listings ask the policy, not a permission name`. ID je
  úkol z plánu, u dílčí agendy podle `docs/port-playbook.md`, krok 0; párový
  commit ve frontendu nese stejné. Práce mimo plán má větu bez ID.
- Bez `Co-Authored-By` a bez jiných stop po nástroji.
- Větev úkolu se zakládá z `develop-backend-laravel` a vrací se do ní
  `--ff-only` na slovo zadavatele. **Push dělá zadavatel.**
- Těsně před pushem, o který zadavatel požádá, projde `composer
  security-audit`: nová zranitelnost shodí CI, i když se závislosti
  neměnily.
- Nález mimo úkol se zapíše a opraví zvlášť.

## Kde se vědomě neřídíme obecnými zvyklostmi

| téma | tady | proč |
| --- | --- | --- |
| přihlášení frontendu | session ve skupině `web`, bez Sanctum | Next volá ze serveru bez `Origin`, Sanctum by session ignoroval |
| oprávnění | `spatie/laravel-permission` jako úložiště pod Policies | „vlastní vs. cizí záznam" rozhoduje Policy |
| fronty | databázový driver, tabulka `queue_jobs` | objem je malý; `jobs` drží práce na tiketech |
| nastavení | `App\Support\Settings\Settings` nad tabulkou, ne `config()` | správce je mění za běhu |
| moduly | `App\Support\Modules\Modules` a výčet `Module` | 19 modulů se závislostmi |
| databáze | PostgreSQL 17 s PostGIS, i v testech | `inet`, `macaddr`, `citext`, PostGIS |
| časy modelů | `$timestamps = false` na `App\Models\Model` | převzaté schéma je nevede |
| soubory | privátní disk, jména podle SHA-256 obsahu | dnešní `media/upload/` je dostupné bez přihlášení |

## Stav přechodu — co ještě není v tomhle tvaru

Tyhle části jsou starší než pravidla výše. **Nový kód je nekopíruje**;
zanikají v dalších úkolech plánu. Funkce, které čekají na jinou agendu, jsou
v `docs/porting/deferred.md`.

### Předloha pro převod další agendy

Postup je v `docs/port-playbook.md`; nová stránka se píše podle členské
stránky, chování se bere ze staré verze.

| co hledáš | kde je předloha |
| --- | --- |
| jak stránka vypadá v novém tvaru | `docs/api/members.md` — rozcestník po souborech členské stránky |
| detail a jeho části | `app/Http/Controllers/Members/MemberController.php` (`show`), `app/Http/Controllers/Affiliations/AffiliationAccountController.php`, `app/Http/Resources/MemberResource.php` |
| výpis | `app/Http/Tables/Members/MemberTicketTable.php` a `MemberTicketController.php` |
| formulář a zápis | `app/Http/Forms/Network/VlanForm.php`, `app/Http/Controllers/Network/VlanController.php` (`create` až `destroy`), `StoreVlanRequest` a `UpdateVlanRequest`, testy `tests/Feature/Http/Controllers/Network/VlanRecordTest.php` |
| práva, stav záznamu, modul | `app/Policies/MemberPolicy.php`, `app/Policies/TicketPolicy.php` |
| testy stránky | `tests/Feature/Http/Controllers/Members/`, `tests/Feature/Authorization/MemberPolicyTest.php`, `tests/Support/ListingCases.php` |
| frontendová půlka | v repozitáři frontendu `app/[lang]/(pages)/(formatted)/members/show/[id]/` a `contract/app/` |
| co stránka dělala ve staré verzi | Kohana `../Freenetis/application` (větev `develop-frontend`) a tatáž stránka ve frontendu, dokud čte starou obálku |

Smazaný kód staré vrstvy se sem nevrací; je v historii větve před commity
úkolu, který ho nahradil.

| co | kde | úkol |
| --- | --- | --- |
| obálka odmítnutí a session | `UiView::refused`, `SessionPayload`, `AuthFormRequest` | úkol, který převede přihlášení |
| archivace převedená jen u VLAN, členů a uživatelů; ostatní modely s archivem ho dostanou se svým portem (`docs/deleting.md`) | `app/Policies/`, katalog oprávnění | fáze 5 |
| české komentáře a vyprávěcí docblocky | napříč `app/` | průběžně |
| schémata staré obálky | `tests/Contract/schema/*.json` mimo `app/`; číslo kontraktu `App\Support\Version\AppContract` kryje obě vrstvy | s koncem obálky |
| menu z backendu (`GET navigation`) | zatím neexistuje; menu drží frontend. `navigation/counts` už existuje (`NavigationCounts`) a počítá jen portované agendy: počet přibývá s portem své agendy | F4.15, fáze 5 |
| `Api\V1\`, `Machine\V1\`, routy `/api` a `/machine` | zatím neexistují | fáze 7 a první klient |

## Vývojová databáze

```bash
docker compose -f compose.dev.yaml up -d
```

PostgreSQL na portu **5433** (podle `compose.dev.yaml` a `.env`; na stroji
zadavatele ho drží jiný projekt a naše běží na **5440**), databáze `freenetis` (vývoj) a
`freenetis_test` (testy). Rozšíření zapínají migrace. Celou vývojovou
databázi naplní jeden příkaz (`php artisan db:seed`); každý model má data
a test hlídá, že žádná tabulka nezůstala prázdná. Testy převodu ze staré
verze smí jen do databází `*_test`.

**Než spustíš testy, migraci nebo seed, ověř, čí databáze na portu běží**
(`docker ps --filter publish=5433`). Není-li to
`freenetis-laravel-postgres-1`, spouštěj příkazy s `DB_PORT` toho
kontejneru: `DB_PORT=5440 vendor/bin/phpunit …`.

Stará verze běží v `../Freenetis` na `localhost:1515`, její databáze na
3306.

## Co platí proti pokynům Boostu

Pod touhle čarou je generovaný blok Laravel Boostu, který `boost:update`
přepisuje. Kde se rozchází s pravidly nahoře, platí pravidla nahoře:

- **„Prefer PHPDoc blocks over inline comments."** Platí oddíl Čistota
  kódu.
- **„Don't create new base folders without approval."** `app/Domain/`,
  `app/Http/Forms/`, `app/Http/Tables/`, `app/Http/Documents/`, `app/Services/`, `app/Legacy/`
  a `app/Support/` jsou schválené.
- **„Run the minimum number of tests".** Platí při práci; před revizí běží
  všechny kontroly (`composer check`, testy jsou v něm).
- **„Only create documentation files if explicitly requested."** Soubory
  v `docs/`, na které odkazuje tenhle soubor nebo plán, jsou vyžádané.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
