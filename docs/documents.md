# Dokumenty k tisku

Dokument je soubor, který backend sestaví z dat a prohlížeč ho ukáže nebo
vytiskne: přihláška za člena, později faktura, smlouva nebo upomínka.
Předlohou je export přihlášky.

| část | kde | předloha |
| --- | --- | --- |
| co v dokumentu stojí | datová třída v `app/Domain/{Agenda}/` a dotaz v jejích `Queries/` | `RegistrationDocument`, `RegistrationDocuments` |
| jak vypadá | Blade šablona v `resources/views/documents/` | `registration.blade.php` |
| texty | `lang/{cs,en}/{dokument}.php`, v jazyce čtenáře | `lang/cs/registration.php` |
| sestavení | `app/Http/Documents/` | `RegistrationPrint` |
| adresa | `GET …?format=pdf` nebo `html`; ověří ji `DocumentFormat`, ten staví i odpověď | `RegistrationExportController` |

## Pravidla

- **PDF vzniká z téhož HTML jako náhled.** `App\Support\Pdf\PdfRenderer`
  ho převádí knihovnou Dompdf: žádné skripty, žádné PHP v šabloně a žádné
  stahování. Dompdf neumí flexbox ani grid, sloupce drží tabulka.
- Hodnota jde do šablony přes `{{ }}`. Bez úprav (`{!! !!}`) se vypíše jen HTML
  z nastavení, které prošlo `App\Support\Html\SafeHtml`: zůstane formátovaný
  text, zmizí skripty, obrázky a všechno, co by se načítalo odjinud.
- Obrázek je v dokumentu jako `data:`.
- Soubor z nastavení (logo, příloha) je **klíč na disku `files`** pod složkou
  organizace. Čte ho `App\Support\Uploads\TenantFile`; cesta jinam, cesta ze
  staré verze ani soubor jiné organizace se neotevře.
- Příloha se připojí za poslední stranu (`PdfRenderer::append`), každá její
  strana ve své velikosti a orientaci. Nastavená příloha, která nejde přečíst,
  znamená odmítnutí 409 s důvodem, ne dokument bez ní.
- Písmo je z rodiny DejaVu, má českou i slovenskou diakritiku. Přihláška má patkové DejaVu Serif jako ve staré verzi.
- Co platí jen pro PDF, a ne pro HTML ani tisk z prohlížeče, patří do `@media dompdf`.
- Odpověď se nikde neukládá (`no-store`) a HTML má vlastní `sandbox`.
- V nabídce Akce je dokument akce `->download($uri)->target('new_tab')`, jedna
  na každý formát. Frontend ji otevře v nové záložce přes
  `/api/freenetis/document`; odmítnutí tam ukáže větou.
- PDF se sestavuje v controlleru, ne při odesílání odpovědi: tam už organizace
  čtenáře neplatí.

## Co ještě chybí

- Nahrání loga, textů a přílohy přijde s portem nastavení. Do té doby má
  převedená instalace v `registration_logo` a `registration_document` cestu
  staré verze (`media/upload/…`), která není klíčem na disku `files`: logo
  chybí a PDF se odmítne. Port nastavení musí soubory převést a klíče přepsat.
  V naší produkci jsou obě hodnoty prázdné.
- Server potřebuje rozšíření PHP `gd` a `fileinfo` (jsou v `composer.json`).

## Testy

Obsah se testuje na HTML, u PDF počet a orientace stran, odmítnutí přílohy
a hlavičky (`RegistrationExportControllerTest`).
