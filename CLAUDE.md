# FreenetIS 2.0 — pravidla projektu

Přepis informačního systému komunitní sítě z Kohany do Laravelu. Stará verze
běží dál a je vedle v `../Freenetis` (větev `develop-frontend`) — čte se z ní
při každém portu.

Plán přepisu a slovník pojmů: `~/.claude/plans/sestaven-pl-nu-pro-update-cheeky-kahan.md`
a `GLOSSARY.md` vedle něj. Verdikt „portuje se / zahazuje" na každý soubor
staré verze je v `../Freenetis/docs/legacy-audit/`.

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

## Stará verze

Při portu se čte vedle v `../Freenetis`. Běží tam docker stack staré verze
(backend na `localhost:1515`, databáze na 3306), takže nový stack si musí vzít
jiné porty.

`db_upgrades/` se nepřehrává — zůstává jako archeologie. Jeho `before`/`after`
callbacky ale obsahují backfill logiku, kterou je potřeba přečíst **před**
návrhem nového schématu.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
