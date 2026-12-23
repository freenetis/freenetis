# Port agendy — postup

Jak převést jednu agendu staré verze. Pravidla, jak má výsledek vypadat, jsou
v `CLAUDE.md` a v dokumentech, na které odkazuje; tady je pořadí, podmínka,
kdy je krok hotový, a na čem se ve fázi 4 opravdu chybovalo.

Kroky jdou po sobě. Kroky 0 až 2 nemění kód. **Kód se píše až po schválení
návrhu zadavatelem.**

## 0. Rozsah

„Krok 5.x“ je bod x v oddílu „Fáze 5 — port po doménách“ plánu (ne kapitola
5.x). Bývá velký; rozděl ho na dílčí agendy, které jde samostatně ukázat
a schválit. Podklady jsou v `~/.claude/plans-recovered/`: plán
a `enterprise-do-planu.md` (oddíl 3.2 rozhodnutí, oddíl 4 funkce po krocích;
`F40` je tam funkce, ne úkol).

ID dílčí agendy je `F5.1a`, `F5.1b` …; navrhneš ho v návrhu a platí jeho
schválením. Založ větev dílčí agendy v obou repozitářích
(z `develop-backend-laravel` a `develop-laravel`).

**Hotovo:** dílčí agenda má navržené ID a větev a rozhodnutí, která ji blokují, jsou
vypsaná. Zadavatel na ně odpoví nad návrhem (krok 2).

## 1. Soupis

Projdi starou verzi (`../Freenetis`, větev `develop-frontend`) a sepiš tabulku
*funkce → kam jde v nové verzi*. Přípustné cíle: převádí se · už převedeno ·
nahrazuje ji … · patří do fáze … · čeká na agendu … · zahozeno rozhodnutím ….

Soupis a návrh leží v `docs/porting/proposals/{ID}.md`, aby je našla i další
relace. Řádek nese soubor a číslo řádku, kde funkce dnes je (stará verze,
produkční frontend nebo `enterprise`).

Kde všude funkce jsou:

- `docs/legacy-audit/` (controllers, models, libraries, helpers, services):
  každý soubor agendy, který má verdikt port, podmíněně nebo přepsat;
- controllery agendy a **každá jejich metoda**, i statické a validační;
- `controllers/json.php` a `controllers/js.php` (našeptávání, dopočítávání);
- pohledy a jejich JavaScript (`views/`, `views/js/`), i ve `views/device*`
  a jiných agendách, které záznam zobrazují;
- modely a **vedlejší účinky uložení a smazání**, `helpers/callback.php`;
- kontroly práv (`docs/porting/permissions.md`) a adresy otevřené bez přihlášení
  (`MY_Controller::$login_not_required`);
- úlohy v `scheduler.php`, hledání, `export`, nástěnka, nastavení, `api`;
- odeslané zprávy a přepočty (`docs/events.md`, Kdy událost vzniká);
- stránky produkčního frontendu (větev `main` repozitáře frontendu)
  včetně tlačítek vedle polí a oken, která otevírají; stránka bez vlastní
  složky se kreslí obecnou `[...shared]` z pohledu staré verze. Funkce
  těchto stránek mají v soupisu vlastní tabulku; co umí navíc proti staré verzi
  (přepnutí a zkopírování GPS, galerie na telefonu), by se jinak ztratilo;
- co přidává `enterprise` (`git grep … origin/enterprise -- application`);
- co na agendu čeká: `docs/porting/deferred.md`, `docs/deleting.md`;
- **každé místo v jiných agendách, které záznam zakládá, mění nebo maže**. Co se
  převede až s jinou agendou, dostane v kroku 9 řádek v `deferred.md`.

Podmínku, na které něco závisí, **spusť** (oddíl Data k porovnání): některé
nikdy nenastanou.

> Fáze 4: „Smazat člena“ se ve výpisu nikdy neukázalo, protože jeho podmínka
> porovnávala špatný typ. Přidání ulice z formuláře člena naopak v návrhu
> chybělo, protože bylo jen tlačítkem vedle pole.

**Hotovo:** každá metoda, akce, pole, sloupec, filtr, tlačítko a kontrola práva
má řádek a cíl, stejně tak každá funkce stránek produkčního frontendu.

## 2. Návrh

Zadavateli česky a stručně: co uvidí uživatel, co se mění a kde, na jaké
části se práce dělí. Samostatně:

- **každá odchylka** od staré verze i od hotového vzoru nového frontendu, se
  zdůvodněním. Funkce staré verze bez plné náhrady odchylka není, ta v nové
  verzi musí být;
- rozhodnutí, každé s doporučením;
- události, které akce ohlásí, a stránky, na kterých bude historie změn;
- co se stane se záznamy, které na měněném visí: úprava ulice ji ve staré verzi
  přesunula do jiné obce, ale její adresní body nechala v té původní;
- co agenda potřebuje a co ještě nemá dohodnutý tvar (`CLAUDE.md`, Co pravidla
  zatím neřeší; `docs/forms.md` a `docs/tables.md`, co zatím neumí).

Návrh a soupis přečte čerstvý agent; dostane zadání slovy zadavatele, soubory
a otázky, ne závěry. Jeho nálezy zapracuj nebo řekni, proč ne.

**Hotovo:** zadavatel návrh schválil; v souboru návrhu je datum a co přitom
změnil, a schválený návrh je prvním commitem větve.

## 3. Výpočty

Jen kde agenda něco počítá, hlavně peníze. Nejdřív charakterizační test proti
staré verzi na kopii dat, na haléř, pak kód.

**Hotovo:** test zachycuje dnešní výsledky včetně krajních případů (přelom
měsíce, nula, záporný zůstatek, chybějící datum) a bez nového kódu padá.

## 4. Data

- Tenant nebo číselník (`docs/tenants.md`), provozovatel (`docs/operators.md`),
  archiv a jedinečnost (`docs/deleting.md`), audit a morph mapa
  (`docs/activity.md`), sloupce `enterprise` (`docs/schema-baseline/`).
- Převod starých dat (`app/Legacy`): co se mění, dostane krok převodu
  a kontrolu předem; text je prostý (`docs/porting/plain-text.md`).
- Každý model má data ze seederu.

**Hotovo:** naplnění prázdné databáze (`migrate:fresh --seed`) i zkušební převod
kopie projdou, každé ve své databázi, a kontrola po převodu nehlásí nic
nového.

## 5. Práva

Napiš celou Policy dřív než první routu, podle `docs/porting/permissions.md`.

**Hotovo:** každá kontrola staré verze ze soupisu má metodu a test.

## 6. Čtení

Výpisy podle `docs/tables.md`, detail po částech podle `CLAUDE.md`, vzor je
`docs/api/members.md`. Dotaz přepiš podle `docs/porting/postgres-traps.md`.

- Spojení nesmí zdvojit řádek ani změnit počet.
- „Prázdné“, `NULL` a nula jsou tři různé věci; stará verze je často slila.
- Souřadnice má Postgres v pořadí délka, šířka; okamžik nese posun.
- Mapování uložených filtrů (`docs/tables.md`, Uložené pohledy) vzniká
  s výpisem.

**Hotovo:** každý sloupec a filtr ze soupisu je ve výpisu nebo má v návrhu
schválenou odchylku a počet řádků sedí se starou verzí na stejných datech.

## 7. Zápis

Formulář podle `docs/forms.md`, zápis podle `CLAUDE.md`. Pravidla přesně jako
ve staré verzi, i ta z JavaScriptu.

- Akce znovu ověří stav záznamu pod zámkem; mezi otevřením a uložením ho mohl
  změnit někdo jiný (`LockMembership`).
- Co pohne penězi, se nejdřív zeptá (`docs/forms.md`, Souhlas s dopadem).
- Cizí služba se volá mimo transakci.
- Akce ohlásí, co se stalo (`docs/events.md`).

**Hotovo:** každé pravidlo má případ 422, každá akce test a její události také.

## 8. Kontrakt a frontend

Podle `AGENTS.md` frontendu: schéma, číslo kontraktu v obou repozitářích,
cíle v `routes.ts`, menu, počty, hledání, nástěnka.

- **Jméno klíče řádku je kontrakt.** Vlastní buňka i ručně psaná stránka čtou
  klíče podle jména; přejmenovaný nebo chybějící klíč spadne tiše.
- Nic není jen na najetí myší.

**Hotovo:** stránka staré obálky zmizela, odpovědi sedí se schématy.

## 9. Vyrovnat odložené

**Hotovo:** každý řádek agendy v `docs/porting/deferred.md` je udělaný
a smazaný, nebo má nový cíl; co odložila tahle agenda, tam přibylo.

## 10. Ověření

- Všechny kontroly obou repozitářů, ne jen testy agendy.
- V prohlížeči: počítač i telefon; čtenář se všemi právy, s vlastními a skoro
  bez práv; jedna organizace i „Všechny organizace“; první klik po načtení.
- Na simulátoru iPhonu a iPadu, když to žádá `AGENTS.md` frontendu.
- **Stará a nová verze vedle sebe nad stejnými daty**: tytéž záznamy, čísla,
  pořadí a dokumenty.

> Fáze 4: chyby, které testy nenašly a prohlížeč ano — první klik po načtení
> znovu načetl tabulku; štítek měnil výšku řádku; pole bylo zamčené, i když
> čtenář právo přijmout žadatele měl.

**Hotovo:** každý řádek soupisu „převádí se“ jsi viděl fungovat.

## 11. Revize, ukázka, commit

1. Nejvýš dvě kola revize čerstvým agentem. Zadání: co úkol chtěl, změněné
   soubory a větev, soupis a schválený návrh, a otázky: dělá to, co stará
   verze; chybí něco ze soupisu; smí někdo, co nemá; dokazují testy, co tvrdí;
   nezavře se cesta pro `enterprise`. Bez tvých závěrů. Skutečné nálezy oprav.
2. Ukaž zadavateli stránky v prohlížeči se scénáři: kdo, kde, co udělá, co má
   vidět, a co je proti staré verzi jinak.
3. Commit až po jeho souhlasu. S ním jdou `docs/api/{agenda}.md`,
   `deferred.md` a oprava tohohle postupu, pokud v něm něco chybělo.

**Hotovo:** zadavatel ukázku přijal a je commitnuto.

## Data k porovnání

- **Kopie produkce** je databáze staré verze `freenetis` v kontejneru
  `freenetis-db-1` (port 3306); čte z ní i stará verze na `localhost:1515`.
  Dotazuj se jen pro čtení (`SET SESSION TRANSACTION READ ONLY`) a jen na
  počty a strukturu, osobní údaje nevypisuj.
- **Zkušební převod** jde do vlastní databáze, ne do vývojové:
  `DB_DATABASE=freenetis_dryrun` a příkazy `freenetis:legacy:preflight`,
  `import` a `verify`. Než databázi přepíšeš, ověř, že ji nikdo nepoužívá.
- **Port Postgresu** ověř dřív, než cokoli spustíš (`CLAUDE.md`, Vývojová
  databáze).
- Vedle sebe se porovnává stará verze na `localhost:1515` a nový frontend
  nad zkušebním převodem téže kopie.
