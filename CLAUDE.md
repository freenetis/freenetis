# FreenetIS 2.0 — pravidla projektu

Přepis informačního systému komunitní sítě z Kohany do Laravelu. Stará verze
běží dál a je vedle v `../Freenetis` (větev `develop-frontend`) — čte se z ní
při každém portu.

Plán přepisu a slovník pojmů: `~/.claude/plans/sestaven-pl-nu-pro-update-cheeky-kahan.md`
a `GLOSSARY.md` vedle něj. Verdikt „portuje se / zahazuje" na každý soubor
staré verze je v `docs/legacy-audit/`, zadání cílového schématu pro baseline
migraci v `docs/schema-baseline/`.

## Tenhle backend není REST API

Frontend **není API klient — je renderer backendových metadat.** Grid, formulář
i detail stránky chodí jako popis toho, co se má vykreslit, ne jako holá data.
Třicet ručně psaných stránek tak pokrývá 394 UI akcí.

Z toho plyne jediné pravidlo, které je potřeba držet nad všemi ostatními:
**`/app/v1` posílá metadata z `app/Ui/`, ne API Resources.** Kdo tuhle vrstvu
obejde a vrátí „čistý" REST, přesune tím stovky stránek práce na frontend.

Tvar těch odpovědí je **zmrazený a testovaný**: schémata jsou
v `../Freenetis/frontend/contract/schema/*.json`, zachycené odpovědi staré
verze v `../Freenetis/frontend/tests/fixtures/`. Kontraktový test je přejímací
podmínka portu, ne formalita.

## Vrstvy

| vrstva | smí obsahovat | nesmí |
| --- | --- | --- |
| Controller | autorizaci, převzetí vstupu, zavolání akce, sestavení odpovědi | SQL, doménovou logiku, výpočty |
| Doménová akce | jedno chování, celé | HTTP, `request()`, `session()` |
| Query objekt | čtení dat | zápisy, rozhodování |
| `app/Ui/` | tvar odpovědi pro frontend | doménová pravidla |

Doména o HTTP neví. To je jediný způsob, jak ji jde testovat bez bootování celé
aplikace — přesně to, co ve staré verzi nejde.

## Čistota kódu je přejímací podmínka

Přepisuje se proto, že se starý kód nedá číst: `MY_Controller` má 1706 řádků,
`callback.php` 5063, `members/show` je jedna metoda o 1044 řádcích. Nový kód,
který sklouzne do téhož, je celý přepis k ničemu.

- **Metoda se vejde na obrazovku.** Tvrdé pravidlo, hlídá ho CI. Co se nevejde,
  patří do doménové akce nebo query objektu.
- **Jeden soubor, jedna odpovědnost.** Druhý důvod soubor měnit znamená ho
  rozdělit. 300 řádků je cíl, na který CI upozorní; blokující je limit metody.
- `declare(strict_types=1)` všude, typované vlastnosti, parametry i návratové
  hodnoty.
- **Jména řeknou, o co jde.** `$d`, `$t`, `$r` zůstávají ve staré verzi.
- Komentář odpovídá na **proč** (netriviální rozhodnutí, chyba v cizí knihovně).
  Co kód dělá, se pozná přejmenováním nebo rozdělením.
- Controllery se dělí **podle zdroje a účelu**, ne podle délky: dnešních 5477
  řádků `members.php` je `MemberController`, `MemberApplicantController`,
  `MembershipController` a `MemberExportController`.

Hlídá to Pint, Larastan na `max`, Rector, kontrola délky metody a kontrola
vrstev — všechno blokující v CI.

## Testy

**Commit s novou funkcí a bez testu je nedodělaný commit.** Stará aplikace má
nulové pokrytí domény, takže jediné, co o správnosti nového kódu bude vědět,
jsou testy psané spolu s ním. Dopisovat je k půl roku starému portu znamená
číst ho celý znovu.

Minimum na jednu portovanou akci:

| co | čím |
| --- | --- |
| chování | jednotkový test doménové akce (Pest) |
| endpoint | feature test **včetně 403 pro nepovolaného** |
| tvar odpovědi | kontraktový test proti fixture |
| netriviální výpočet | charakterizační test proti staré verzi na reálných datech |

Charakterizační test se píše **před** portem: zafixuje výstup staré funkce na
reálných datech a po portu se porovná. Platí tam, kde je logika nejasná —
bankovní párování, odečet poplatků, výpočet expirace členství.

## Commity

- Formát `ÚKOL-ID: co se změnilo` v angličtině, ID odkazuje na úkol z plánu.
- Popisuje **proč**, ne výčet souborů — ten je v diffu.
- **Žádné `Co-Authored-By`** a žádné jiné stopy po nástroji.
- Commituje se průběžně: jedna doména, jedna vrstva, jeden opravený nález.
  U přepisu týhle velikosti musí jít regrese najít jedním `git bisect`.
- Práce na `develop-backend-laravel`. **Push dělá zadavatel sám.**
- Nález, který s úkolem nesouvisí, se **zapíše a opraví zvlášť** — nezaslepuje
  se mimochodem.

## Kde se neřídíme obecnými Laravel zvyklostmi

Tohle jsou vědomá rozhodnutí, ne opomenutí. Obecný Laravel skill bude radit
jinak — platí tahle sekce.

| téma | tady | proč |
| --- | --- | --- |
| odpovědi pro frontend | metadata z `app/Ui/` | server-driven UI (R1) — viz první sekce |
| filtrování gridů | **vlastní model filtru**, ne `spatie/laravel-query-builder` | filtr je součást kontraktu a má vlastní uložené pohledy (`grid_views`, K7) |
| oprávnění | `spatie/laravel-permission` jako **úložiště pod Policies** | osa objektu a „vlastní vs. cizí záznam" zůstává v Policy (5.5) |
| autorizace rout | **každá routa má explicitní rozhodnutí** | test nad registrem rout selže na routě bez Policy nebo bez `->withoutAuthorization()` s důvodem |
| fronty | **databázový driver**, ne Redis | objem je malý; Redis se přidá, až to ukáže měření (N8) |
| nastavení aplikace | typovaná settings třída nad tabulkou, ne `config()` | 203 klíčů mění správce za běhu; tajemství s `encrypted` castem (P2) |
| databáze | **PostgreSQL** | přísnější `GROUP BY`, `LIMIT y OFFSET x`, `COALESCE`, `string_agg`, `ON CONFLICT`, `citext` na identitu (login, e-mail) |
| peníze | `numeric`, shoda **na haléř** | kontrolní součty převodu to ověřují |
| jazyk | `Accept-Language` | ze starých URL mizí jazykový segment (4.2) |
| cesty | `/app/v1` frontend · `/api/v1` veřejné · `/machine/v1` stroje · `/version` bez verze | 5.3 |
| soubory | privátní disk, jména podle SHA-256 obsahu | dnešní `media/upload/` je dostupné bez přihlášení (5.15) |
| veřejné a strojové API | nová logika, **zachovaný tvar odpovědí** | volá je síťová infrastruktura, kterou nelze nasadit ve stejnou chvíli (5.3, 8.3) |

## Vývojová databáze

```bash
docker compose -f compose.dev.yaml up -d
```

PostgreSQL 17 s PostGIS na portu **5433**, databáze `freenetis` pro vývoj
a `freenetis_test` pro testy. SQLite se nepoužívá ani lokálně — baseline sahá
na PostGIS, `inet` a `macaddr`, takže by na ní neproběhla migrace a rozdíl by
se ukázal až v pipeline. Rozšíření zapínají migrace, ne init skript: schéma
vzniká jen z migrací (5.8).

## Stará verze

Při portu se čte vedle v `../Freenetis`. Běží tam docker stack staré verze
(backend na `localhost:1515`, databáze na 3306), takže nový stack si musí vzít
jiné porty.

`db_upgrades/` se nepřehrává — zůstává jako archeologie. Jeho `before`/`after`
callbacky ale obsahují backfill logiku, kterou je potřeba přečíst **před**
návrhem nového schématu.

## Co platí proti pokynům Boostu

Pod touhle čarou je generovaný blok Laravel Boostu, který `boost:update`
přepisuje. Kde se rozchází s pravidly nahoře, platí pravidla nahoře — a na
čtyřech místech se rozchází doopravdy:

- **„Default to Eloquent API Resources."** `/app/v1` posílá metadata
  z `app/Ui/`. U `/api/v1` je tvar odpovědi daný kontraktem staré verze
  a hlídá ho kontraktový test, takže Resource smí být nanejvýš implementační
  detail — nikdy zdroj toho, jak odpověď vypadá.
- **„Prefer PHPDoc blocks over inline comments."** PHPDoc nese to, co
  signatura neunese (tvary polí). Vyprávění o tom, co kód dělá, nahrazuje
  přejmenování nebo rozdělení.
- **„Don't create new base folders without approval."** `app/Domain/`,
  `app/Ui/`, `app/Legacy/` a `app/Support/` schválil plán — zakládají se bez
  doptávání.
- **„Only create documentation files if explicitly requested."**
  `docs/port-playbook.md` a audit staré verze jsou zadané plánem, tedy
  vyžádané.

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

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

</laravel-boost-guidelines>
