# Výpisy a akce

Závazný popis výpisů `/app/v1` a akcí, které backend nabízí. Backend říká,
co výpis ukazuje, jak se filtruje a co se s řádkem smí dělat; frontend to
jen vykreslí. Vrstva stojí od úkolu F4.10 (členská stránka); výpisy
členů, žadatelů a uživatelů na ní stojí od F4.12, pohledy od F4.13, výpis
a detail VLAN od F4.11, archiv od F4.14.

## Jedna deklarace, dvě čtení

Tabulka je třída v `app/Http/Tables/{Agenda}/`, stavební díly (`Table`,
`Column`, `Filter`, `Action`, `RecordActions`, `Icon`, `Mobile`) jsou
v `app/Http/Tables/Schema/`. Vzorem je `app/Http/Tables/Members/`.

```php
/** @extends Table<Member> */
final class MemberTicketTable extends Table
{
    protected string $key = 'members.tickets';

    protected string $translations = 'tickets';

    protected string $resource = TicketResource::class;

    protected array $defaultSort = ['-create_date', '-id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::badge('state')->options(TicketState::class)->sortable()->hideable(),
            Column::text('type_name')->sortable(by: 'type')->hideable(),
            Column::text('title')->sortable()->searchable(),
            Column::text('comment')->searchable()->hiddenByDefault(),
            Column::datetime('create_date')->sortable()->hideable(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('state')->options(TicketState::class)->negatable(),
            Filter::date('create_date'),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::create("tickets/create?member={$this->parent->id}")->can('create', Ticket::class),
            Action::show('tickets')->can('view'),
            Action::edit('tickets')->can('update'),
            Action::delete('tickets')->can('delete'),
        ];
    }
}
```

Velikost stránky (`$perPage`, výchozí 25) a nabídku (`$perPageOptions`,
výchozí 25/50/100) tabulka přepíše, když potřebuje jiné.

Controller tabulku postaví pro čtenáře a pro záznam, pod kterým výpis
visí, a nechá ji odpovědět:

```php
public function index(Request $request, Member $member, #[CurrentUser] User $user): AnonymousResourceCollection
{
    $table = MemberTicketTable::for($user, $member);

    return $table->answer($table->rows($member->tickets()->with('ticketType.translations'), $request));
}
```

- `rows()` omezí dotaz na deklarované řazení, hledání a filtry
  (`spatie/laravel-query-builder`) a stránkuje.
- `answer()` pošle řádky přes Resource tabulky, každému doplní akce,
  které u něj platí, a do `meta` dá popis výpisu.
- Podle čtenáře tabulka vynechá sloupce, filtry a akce za právem;
  z nadřazeného záznamu (`$this->parent`) doplní adresy akcí.

Sloupec, filtr ani akce, které nejsou v deklaraci, v adrese nejdou použít
(400) a frontend je nenabídne.

## Tvar odpovědi

```json
{
  "data": [
    { "id": 7, "state": 2, "state_name": "Řeší se", "title": "Výpadek",
      "member_id": 5, "member_name": "Novákovi",
      "create_date": "2026-03-01T08:30:00+01:00", "price": "0.00",
      "deleted_at": null,
      "actions": ["show", "edit"] }
  ],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": {
    "current_page": 1, "last_page": 3, "per_page": 25, "total": 61,
    "key": "tickets",
    "per_page_options": [25, 50, 100],
    "default_sort": ["-create_date", "-id"],
    "columns": [
      { "name": "state", "label": "Stav", "type": "badge", "sortable": true,
        "searchable": false, "visible": true, "hideable": true,
        "options": [ { "value": 2, "label": "Řeší se", "tone": "warning" } ] },
      { "name": "title", "label": "Název", "type": "link", "sortable": true,
        "searchable": true, "visible": true, "hideable": false,
        "link": { "resource": "tickets", "key": "id" } }
    ],
    "filters": [
      { "name": "state", "label": "Stav", "type": "select",
        "options": [ { "value": 2, "label": "Řeší se" } ] },
      { "name": "create_date", "label": "Vytvořeno", "type": "date" }
    ],
    "actions": [
      { "name": "create", "label": "Přidat tiket", "icon": "add", "scope": "table",
        "kind": "form", "uri": "tickets/create?member=5", "target": "dialog",
        "after": "reload" },
      { "name": "show", "label": "Zobrazit", "icon": "show", "scope": "row",
        "kind": "navigate", "to": { "resource": "tickets", "id": "{id}" } },
      { "name": "edit", "label": "Upravit", "icon": "edit", "scope": "row",
        "kind": "form", "uri": "tickets/{id}/edit", "target": "dialog",
        "after": "reload" },
      { "name": "delete", "label": "Smazat", "icon": "delete", "scope": "row",
        "kind": "request", "method": "DELETE", "uri": "tickets/{id}",
        "confirm": "Chcete opravdu smazat tento záznam?", "tone": "danger",
        "after": "reload" }
    ],
    "mobile": { "title": "title", "identifier": "id", "badges": ["state"],
                "lines": ["member_name", "create_date"] },
    "chosen_columns": { "shown": ["comment"], "hidden": ["create_date"] }
  }
}
```

## Sloupce

| `Column::…` | `type` | co frontend kreslí |
| --- | --- | --- |
| `text` | `text` | hodnotu |
| `number` | `number` | číslo zarovnané vpravo |
| `money` | `money` | částku s měnou instalace |
| `date`, `datetime` | stejnojmenný | datum podle jazyka |
| `boolean` | `boolean` | ano/ne |
| `badge` | `badge` | štítek; popisek a `tone` z `options` |
| `link` | `link` | odkaz na záznam zdroje `link.resource` s id z `link.key` |
| `organization` | `organization` | iniciály organizace podle slugu; přidává ho rámec, tabulka ho nedeklaruje (`docs/tenants.md`) |

- Popisek sloupce i filtru se bere z `{agenda}.fields.{name}` — týž klíč
  jako pole formuláře. Popisky možností štítku dává výčet (`label()`,
  `tone()`).
- Odkaz (`link`) míří na zdroj a id; kterou stránkou frontend zdroj
  kreslí, ví frontend. Čtenáři, který záznamy cílového zdroje číst nesmí,
  tabulka sloupec deklaruje jako `text`.
- `->sortable()` a `->searchable()` smí mít jen sloupec, který databáze
  umí řadit a prohledat. Sloupec počítaný nebo přeložený se řadí podle
  jiného sloupce zápisem `->sortable(by: 'type')`; pořadí, které jeden
  sloupec nevyjádří, dostane dotaz zápisem `->sortableVia(...)`.
- `->hideable()` posílá `hideable: true`: uživatel smí sloupec skrýt.
  Sloupec bez něj je vidět vždy a frontend ho mezi sloupci k výběru
  nenabídne; tak zůstávají třeba ID a jméno člena. Výchozí je
  neskrývatelný, každý další sloupec se tedy označí.
- `->hiddenByDefault()` posílá `visible: false`; uživatel si sloupec
  zapne, a tím ho smí i skrýt (`hideable` zahrnuje).
- Výchozí sloupce jsou dvoje: na široké obrazovce `visible`, na telefonu
  sloupce karty (`mobile()`, oddíl Mobilní karta).
- **Výběr sloupců si uživatel pamatuje**, na počítači i na telefonu stejně:
  ukládá se, co k výchozím přidal a co z nich skryl, ne celá sada.
  Vrácené přepnutí se do výběru nezapíše: sloupec zpátky ve výchozím stavu
  zařízení, na kterém ho uživatel přepnul, z výběru zmizí. Zbytek
  zůstává podle výchozích zařízení, takže sloupec, který do tabulky
  přibude, se objeví podle svého výchozího.
  - `PUT table-columns/{table}` s tělem `{shown: [...], hidden: [...]}`
    výběr uloží (204), dva prázdné seznamy ho zapomenou. `{table}` je
    `meta.key` výpisu z `App\Http\Tables\Tables`; jiný klíč odpoví 404.
  - Routa nic neautorizuje: uživatel mění jen vlastní výběr. Jméno sloupce
    se kontroluje jen tvarem, protože sloupce výpisu závisí na čtenáři
    a na rodiči; výpis vrací výběr v `meta.chosen_columns` pročištěný od
    sloupců, které čtenáři nedeklaruje nebo které skrýt nesmí (`null`,
    když nic nezbude).
    Frontend pak ukládá celý výběr znovu, takže sloupec, ke kterému
    uživatel mezitím ztratil právo, z výběru při další změně vypadne.
  - Sloupec, podle kterého se filtruje, frontend ukáže vždy, ale do výběru
    ho uloží, jen když ho uživatel zvolil sám.
- Výčet, ze kterého sloupec nebo filtr bere možnosti, implementuje
  `App\Models\Enums\Labelled` (`label()`, `tone()`); krátký číselník jde
  předat jako pole `hodnota => popisek`. Odstíny: `success`, `warning`,
  `danger`, `info`.
- **Sloupec za právem se nedeklaruje** čtenáři, který právo nemá
  (`->when($user->can(...))`): pak ho nejde zobrazit, řadit ani hledat
  a Resource jeho klíč neposílá.
- Buňka, kterou žádný typ neunese, má ve frontendu vlastní vykreslení
  zapsané podle `meta.key` a jména sloupce. Typ sloupce je pak `text`
  a řádek nese hodnoty, které to vykreslení čte.

Nový typ znamená čtyři věci v jednom úkolu: případ ve výčtu tady,
komponentu ve frontendu, úpravu schématu `tableMeta` a řádek v tabulce
výše.

## Hledání a filtry

- Jedno hledací pole nad tabulkou je `filter[search]=…` a hledá ve všech
  `searchable` sloupcích bez ohledu na velikost písmen a diakritiku
  (`nova` najde `Novák`, `cerna` najde `Černá`). Každé hledání textu jde
  přes `App\Support\Database\TextMatch`.
- Filtr se ptá **podmínkami**: podmínka je operace a hodnota, a tentýž
  filtr jde použít vícekrát. Adresa nese každou podmínku pod jejím
  pořadím v rámci operace:

  ```
  filter[name][contains][0]=novák
  filter[name][contains][1]=jan
  filter[name][not_contains][0]=s.r.o.
  filter[id][gte][0]=5&filter[id][lte][0]=20
  ```

  Všechny podmínky platí zároveň, ať jsou z jednoho filtru nebo z více.
  Pořadí je v adrese proto, že frontend nese parametry jako mapu a dva
  stejné klíče by splynuly.
- Které operace filtr nabízí, určuje jeho typ; popis je nese jako
  `operations`, první je ta, kterou čtenář nejspíš myslí:

| `Filter::…` | operace | hodnota |
| --- | --- | --- |
| `text` | `contains`, `is` | text; obojí bez ohledu na velikost písmen a diakritiku, `is` celá hodnota |
| `select` | `is` | jedna nebo víc hodnot oddělených čárkou — „je jedno z" |
| `boolean` | `is` | `1` nebo `0` |
| `number` | `eq`, `neq`, `lt`, `lte`, `gt`, `gte` | číslo |
| `date` | `eq`, `neq`, `lt`, `lte`, `gt`, `gte` | den jako `YYYY-MM-DD`, porovnává se celý den |
| `network` | `in` | adresa nebo síť `10.0.0.0/24` |
| `empty` | `empty`, `not_empty` | `1` |

- Další operace filtr nabízí jen tam, kde to tabulka povolí:
  `->negatable()` přidá zápory (`not_contains`, `is_not`, `not_in`),
  `->emptiable()` přidá `empty` a `not_empty` (jde i u čísla a data:
  „datum vystoupení je prázdné"), `Filter::text('login')->exact()`
  nabízí jen celou hodnotu (`is`), `->partOnly()` jen část (`contains`)
  — pro sloupec, který drží víc hodnot spojených do jedné (přihlašovací
  jména člena). Operace, kterou filtr nenabízí, odpoví 400; výchozí
  podmínka s takovou operací je chyba deklarace (`LogicException`).
- Záporná operace (`not_contains`, `is_not`, `not_in`, `neq`) ponechá
  řádky, které ve sloupci nic nemají. `empty` bere za prázdné `NULL`
  i prázdný řetězec.
- **Hodnoty vybrané ze sloupce.** Filtr `text` a `number`, který se
  ptá vlastního sloupce (bez `via` a `partOnly`), nabízí navíc `one_of`
  a `not_one_of`. Hodnoty pod jednou z nich jsou jedna podmínka:
  `filter[tag][one_of][0]=10&filter[tag][one_of][1]=20` je „tag je 10
  nebo 20“, `not_one_of` „žádná z nich“ a řádek bez hodnoty projde.
  S ostatními podmínkami platí zároveň. Text se porovná celý, včetně
  velikosti písmen (na rozdíl od `is`), jen bez toho, co Laravel
  z hodnoty v adrese ořízne (mezery, tabulátory, nedělitelné
  a neviditelné znaky — `Str::trim`); číslo jako číslo (desetinná čárka
  i číslo širší než sloupec). Nejvýš `Filter::MOST_PICKED` (100) hodnot
  pod operací, jinak 400 — tolik, kolik ukáže seznam hodnot; uložený
  pohled unese podmínky obou operací i další.
  Operace nabízí každý takový filtr, `not_one_of` i bez `negatable()`,
  aby uložený pohled s nimi platil i čtenáři, kterému se hodnoty
  nenabízí.
- `->offersValues()` nabídne hodnoty sloupce k výběru: popis filtru nese
  `values: true` a `one_of`, `not_one_of` stojí první. Jen pro filtr
  `text` nebo `number` vlastního sloupce (jinak `LogicException`)
  a jen pro sloupec, který Resource ukazuje vždy, jak je v databázi.
  Hodnoty dostane jen čtenář, kterému je deklarovaný sloupec stejného
  jména jako filtr. Když se hodnoty čtou v jiném sloupci (jméno
  v celém jménu), řekne to `->offersValues(shownBy: 'full_name')`.
- `->offersValuesFrom($hodnoty)` nabídne hodnoty filtru, který vlastní
  sloupec nemá (`via` — telefon uživatele). Uzávěra dostane dotaz
  výpisu, hledanou část a nejvyšší počet a vrátí
  `list<array{value, count}>`; vybrané hodnoty dostane `via` najednou
  pod `one_of` a `not_one_of`.
- Hodnoty vrací `GET {zdroj}/filters/{filtr}/values` (route
  `->can('viewAny', …)`, controller `{Model}FilterValueController`,
  `Table::values()`) s parametry výpisu a nepovinným `q`:
  `{"data": [{"value": "10", "count": 3}, {"value": null, "count": 1}],
  "meta": {"complete": true}}`. Počítá se nad stejným dotazem jako
  výpis — s jeho právy, archivem, hledáním a ostatními filtry —, jen
  bez toho, co je vybrané pod filtrem samým (jeho jiné podmínky platí).
  Počítá se nad řádky výpisu jako poddotazem, takže dotaz agendy smí
  seskupovat i spojovat. `null` jsou řádky bez hodnoty (u textu
  i prázdný řetězec a to, co Laravel ořízne), stojí poslední; vybrat je
  jde jen jako `not_one_of` ostatních. Nejvýš `Table::MOST_VALUES` (100) hodnot podle
  pořadí sloupce; víc řekne `complete: false` a zúží je `q`.
- Rozsah jsou dvě podmínky (`gte` a `lte`). Čárka odděluje hodnoty jen
  u `select`; jinde je součástí toho, co čtenář napsal, stejně jako slova
  `true` a `false`.
- `->default('gte', '2026-01-01')` dá filtru výchozí podmínku, další
  volání přidá další; popis je nese jako
  `default: [{operation, value}]`. Platí, dokud adresa filtr neuvede —
  cokoli adresa o filtru řekne, nahradí jeho výchozí podmínky celé.
- Filtr uvedený bez hodnoty (`filter[state]=`, i `filter[state][is][0]=`)
  znamená „nefiltrovat": nic neomezí, výchozí podmínky filtru vypne
  a nikdy neodpoví 400. Frontend tak pošle prázdnou hodnotu, když čtenář
  zruší poslední podmínku filtru s výchozí hodnotou.
- Jiný tvar adresy odpoví 400: holá hodnota (`filter[state]=1`, tak se
  filtry psaly dřív), hodnota pod operací, která není seznam, seznam
  v seznamu. `empty` a `not_empty` berou jen `1`.
- `boolean` bere `1`, `0`, `true` a `false`, jinak 400.
- Hodnota možnosti `select` nesmí obsahovat čárku: ta hodnoty odděluje.
- `select` s deklarovanými `options` bere jen hodnoty, které nabízí;
  jiná hodnota odpoví 400. `select` bez `options` bere jen celá čísla
  (nejvýš 18 číslic, jinak 400) — sloupec za ním je typicky cizí klíč;
  filtr nad textovým sloupcem to řekne `->ofText()` a bere pak jakýkoli
  text.
- `number` bere celé nebo desetinné číslo (nejvýš 30 číslic před
  čárkou a 10 za ní, jinak 400). Hodnota mimo rozsah sloupce se
  neořezává: porovná se, jak je, takže
  `filter[priority][gte][0]=99999999999` nenajde nic.
- `page` je kladné celé číslo o nejvýš devíti číslicích, jinak 400;
  stránka za koncem výpisu je prázdná.
- Filtr podle sloupce za právem se čtenáři bez práva nedeklaruje, takže
  v adrese odpoví 400 jako každý neznámý.
- `->via(fn (Builder $query, string $operation, array $values) => …)`
  dá filtru vlastní podmínku tam, kde nestačí sloupec (přesměrování
  podle pole typů, oblast přes `EXISTS`). Dostane každou operaci, kterou
  filtr nabízí, i `empty` a `not_empty` (s hodnotou `1`). Hodnoty `select`
  a `boolean` dostane ověřené, u ostatních typů to, co čtenář napsal;
  SQL patří do dotazové třídy v `Domain`.
- Lišta filtrů: nad tabulkou stojí za každou podmínku štítek
  („Jméno obsahuje novák ×") a tlačítko „Přidat filtr", které nabízí
  všechny deklarované filtry — i ty, které mají sloupec. Klik na štítek
  podmínku změní, křížek ji zruší; výchozí podmínky jsou vidět jako
  štítky od začátku. Trychtýř v hlavičce sloupce je jen zkratka: přidá
  podmínku na svůj sloupec a ukazuje, kolik jich sloupec má. Podmínka se
  použije až tlačítkem v editoru, ne při psaní. Na úzké obrazovce se
  štítky sbalí za tlačítko s jejich počtem.
- Sloupec, podle kterého se filtruje, je vidět vždy, i když je
  ve výchozím stavu skrytý nebo ho čtenář skryl; ve výběru sloupců je
  zamčený a ikona říká proč. Po zrušení filtru se vrátí, jak byl.
  Sloupec, podle kterého se jen řadí, skrýt jde.
- Sloupce podle čtenáře: resource řádku s traitem `ListsColumns` dostane
  od `Table::answer()` jména deklarovaných sloupců a klíč za právem,
  modulem nebo nastavením pošle jen tehdy, když je jeho sloupec
  deklarovaný (`$this->when($this->declares('balance'), …)`).
- Stav v adrese stránky: výpis, který je celou stránkou (`AppTable`
  s `inAddress`), píše to, na co se ptá, do adresy stejnými parametry,
  jakými se ptá backendu, a z adresy se otevře. Adresa, kterou backend
  odmítne 400 (filtr za právem, které čtenář nemá), otevře výpis bez
  filtrů a řekne to; jiné selhání prvního načtení adresu nemění.
  Výpisy uvnitř detailu stav v adrese nemají — je jich na stránce víc.

## Stránkování

Velikost stránky a nabízené možnosti určuje tabulka (`$perPage`,
`$perPageOptions`) stejně jako výpis ve staré verzi. `?per_page=` mimo nabídku odpoví 400. Výchozí řazení
(`$defaultSort`) končí jednoznačným sloupcem.

## Akce

**Co se smí dělat, říká backend.** Akce je deklarovaná na tabulce (nebo
na Resource detailu) a frontend ji jen nakreslí a provede.

| klíč | význam |
| --- | --- |
| `name` | jméno akce, `snake_case` |
| `label` | přeložený text, z `{agenda}.actions.{name}` (společné akce z `tables.actions.{name}`) |
| `icon` | klíč z výčtu `Icon`; frontend má ke každému klíči ikonu a pro neznámý klíč náhradní |
| `scope` | `table` (tlačítko nad výpisem), `row` (u řádku), `record` (na detailu), `selection` (nad vybranými řádky) |
| `selects` | jen u `selection`: klíč řádku, jehož hodnoty se spojené čárkou dosadí do `uri` za `{selected}` |
| `kind` | `navigate` — přejít na stránku · `form` — otevřít formulář popsaný na `uri` · `request` — poslat `method` na `uri` · `download` — stáhnout z `uri`, s `new_tab` ukázat dokument v nové záložce (`docs/documents.md`) |
| `to` | u `navigate` kam vede: `{resource, id}` pro stránku záznamu, nebo `{resource, query}` pro výpis jiné agendy s filtrem (`{"resource": "devices", "query": {"filter[user_id]": "{id}"}}`). U jiné akce kam po úspěchu: `{resource, id}` s `after: open_record`, kde `{id}` doplní frontend z `data.id` odpovědi zápisu, nebo `{resource}` s `after: open_listing`. Kterou stránkou frontend zdroj kreslí, ví frontend. |
| `uri` | adresa pod `/app/v1`. Hodnoty nadřazeného záznamu doplní backend; z řádku se doplní `{klíč}`, vnořená hodnota `{redirection.message_id}`, vždy zakódovaně pro adresu |
| `method` | jen `request`: `POST`, `PUT` nebo `DELETE` |
| `target` | `page` (výchozí), `dialog`, `new_tab` |
| `after` | co po úspěchu: `reload` výpisu nebo detailu, `open_record` (přejít na vzniklý záznam), `open_listing` (přejít na výpis, třeba po smazání na detailu), `none`; cíl dvou přechodů je v `to` |
| `confirm` | přeložená otázka, na kterou se frontend zeptá před provedením |
| `tone` | `primary` u hlavní akce výpisu, `danger` u akce, která ničí; pořadí akcí je pořadí deklarace |

U akcí záznamu (`scope: record`) navíc:

| klíč | význam |
| --- | --- |
| `section` | `{name, label, order}`: nadpis, pod kterým akce stojí v nabídce „Akce“; výčet `ActionSection`, `order` je pořadí ve výčtu a frontend podle něj sekce řadí. Bez sekce akce záznamu skončí výjimkou; hotové zápisy (`edit()`, `archive()` a další) ji mají, vlastní akce píše `->section(ActionSection::Membership)` |
| `prominent` | `true` u akce, která má vedle nabídky i vlastní tlačítko (`->prominent()`); v nabídce zůstává a na telefonu a v nabídce karty je jen v ní |

Detail záznamu má v hlavičce jednu nabídku „Akce“ se všemi akcemi
(schváleno 23. 12. 2026). Nová sekce přibude, až když do ní patří akce.

- **Akce se deklaruje, až když její cíl v tomhle backendu existuje.**
  Test každého výpisu ověřuje, že adresa každé akce vede na registrovanou
  routu. Rozhodnutí (metoda Policy) se při portu píše a testuje hned,
  i když akce na svůj cíl ještě čeká.
- **Každá akce stojí na metodě Policy** (`Action::edit()` na `update`,
  vlastní akce `->can('sendSms')`). Akci, kterou čtenář nesmí u žádného
  řádku, `meta.actions` neobsahuje.
- **Řádek říká, které akce u něj platí:** `"actions": ["show", "edit"]`.
  Rozhoduje Policy nad záznamem řádku, takže podmínky jako „jen u adresy,
  která má přesměrování" jsou v Policy, ne ve frontendu.
- Policy se u řádku ptá jen na to, co je načtené (atributy a relace
  z `with()`); dotaz na řádek je chyba, kterou chytí test stropu dotazů.
- Akce, která míří na jiný záznam než řádek (`->on('account')`), se ptá
  Policy záznamu z té relace; výpis ji načítá s řádky (`with('account')`).
  Akce nad výpisem jmenuje, čeho se ptá: `->can('create', Ticket::class)`.
- Když o řádku nejde rozhodnout bez dalšího záznamu (kontakt může mít víc
  uživatelů, práva se ptají na toho, jehož stránka to je), dostane ho
  metoda Policy druhým argumentem: `->can('update')->beside($user)`.
- Kam se formulář akce odešle, říká popis formuláře (`meta.submit`).
- Hodnotu, která patří k výpisu jako celku (člen je na bílé listině),
  nese `meta.summary` — seznam `{name, label, value, tone}`.
- Standardní akce mají hotové zápisy: `Action::create()`, `show()`,
  `edit()`, `archive()`, `restore()`, `delete()`. Přechod po úspěchu se
  píše `->after('open_record', 'vlans')` nebo `->after('open_listing', 'vlans')`.
  `archive()` míří na `DELETE {zdroj}/{id}`, `delete()` na
  `DELETE {zdroj}/{id}/permanently`; model bez archivu maže
  `Action::delete('zdroj', archived: false)` přímo `DELETE {zdroj}/{id}`
  (`docs/deleting.md`). Vlastní:

```php
Action::make('send_sms')->icon(Icon::Sms)->form('sms-messages/create?contact={id}')
    ->can('sendSms'),
Action::make('cancel_redirection')->icon(Icon::Cancel)
    ->request('DELETE', 'ip-addresses/{id}/redirection')->confirm()
    ->can('cancelRedirection'),
```

- Detail záznamu nese akce stejně: `data.actions` je seznam jmen,
  `meta.actions` jejich popis se `scope: "record"`. Deklaruje je třída
  `RecordActions` vedle tabulek agendy (`MemberActions`). Klíč `abilities`
  proto v odpovědích není; co není akce (které záložky stránka má), říká
  `sections`.
- Frontend z oprávnění ani ze stavu záznamu nic neodvozuje.

### Akce nad vybranými řádky

Navrženo a použito ve F4.5 (žadatelé, přihlášky), čeká na schválení
zadavatele.

```php
Action::make('approve_selected')->icon(Icon::Approve)
    ->form('approvals/create?affiliations={selected}')->ofSelected('affiliation_id')
    ->can('approveAmongOthers')->on('listedAffiliation'),
```

- Zaškrtávátko má jen řádek, který akci jmenuje v `actions`; o tom
  rozhoduje Policy jako u každé jiné akce řádku.
- Výběr platí pro zobrazenou stránku. Zruší se po provedení akce a při změně
  stránky, řazení, hledání nebo filtru.
- Request výběr čte přes `PicksAffiliations`: nejvýš 200 záznamů, všechny
  u jednoho provozovatele. Právo na akci samotnou se ptá vždy, i když žádný
  z vybraných pro ni už není; pak se Policy ptá na každý záznam. Ten, na
  který akce mezitím přestala platit nebo který zmizel, ostatní nezastaví
  a odpověď ho uvede ve `meta.warnings`.
- Výsledek s upozorněními zůstane nad výpisem, dokud ho čtenář nezavře.
- Odpověď nese jen `meta` (`membershipsChanged`), `data` nemá.

## Archiv

Které modely se archivují a co s tím souvisí, říká `docs/deleting.md`.

- `destroy` archivuje každý model se `SoftDeletes`.
- Tabulka, jejíž řádky se archivují, to řekne metodou `archive()`, která
  vrací model (`VlanTable` → `Vlan`). Výpis pak:
  - nese v `meta.archive` klíč, ve kterém řádek popisuje archivaci
    (`{"key": "archived"}`, objekt `{at, by?, note}` z `DescribesArchive`);
    řádek ho nese vždy, `null` u záznamu v provozu. Frontend pozná
    archivovaný řádek jen podle tohohle klíče;
  - načte kdo archivoval (`archival.causer`) pro celou stránku najednou;
  - nabídne filtr `archive` typu `select` s volbami `active`
    a `archived` (obě = vše), výchozí je `active`, čtenáři, kterému
    Policy dovolí `viewTrashed`. Bez práva filtr deklarovaný není: ve
    `meta.filters` chybí, v adrese odpoví 400 a výpis archivované
    nevrátí. Uložený pohled filtr nese jako každý jiný; čtenář, který
    právo ztratí, ho dostane v `dropped`.
- Archivovaný řádek má z akcí jen ty, které Policy dovolí: `show`,
  `restore` a `delete`. `update` a `delete` (archivace) odpovídají
  u archivovaného 404, `restore` a `forceDelete` u záznamu v provozu
  taky.
- Routy, které archivovaný záznam vážou, nesou `->withTrashed()`:
  `show`, části detailu, `restoration` a `permanently`. `edit`, `update`
  a `destroy` ho nevážou (404).
- Archivace je akce `form`: dialog `GET {zdroj}/{id}/archival/create`
  (`{Model}ArchivalController@create`, `ArchiveForm`) odešle
  `DELETE {zdroj}/{id}` s nepovinnou poznámkou; `destroy` odpoví
  Resource záznamu s `meta.message` jako jiný zápis.
- Obnovení je `PUT {zdroj}/{id}/restoration` s potvrzením → Policy `restore`,
  `{Model}RestorationController@update`; obnovení záznamu, jehož
  jedinečnou hodnotu mezitím dostal jiný, odpoví 409.
- Trvalé smazání je `DELETE {zdroj}/{id}/permanently` → Policy
  `forceDelete`, `{Model}DeletionController@destroy`, jen z archivu.

## Uložené pohledy

Pohled je pojmenovaný stav výpisu pod `meta.key`: řazení, hledání,
filtry, velikost stránky a volitelně sloupce. Drží ho jen výpis, který
nevisí pod záznamem — tabulka to řekne metodou `listing()`, která vrací
model výpisu (`MemberTable` → `Member`). Výpisy na detailu záznamu
pohledy nemají.

| adresa | k čemu |
| --- | --- |
| `GET table-views/{table}` | pohledy, které čtenář vidí: nejdřív vlastní, pak veřejné |
| `POST table-views/{table}` | uložit nový pohled (201) |
| `PUT table-views/{table}/{view}` | přejmenovat, změnit obsah, zveřejnit, skrýt, nastavit veřejný výchozí |
| `DELETE table-views/{table}/{view}` | smazat (200 s `meta.message`) |
| `PUT table-views/{table}/default` | `{view: id \| null}` — vlastní výchozí pohled čtenáře (204) |

- Obsah pohledu (`definition`):
  `{v: 1, sort, search, filters: [{name, conditions: [{operation, value}]}], columns, per_page}`.
  `filters` je seznam, protože jsonb nedrží pořadí klíčů. Filtr s prázdným
  `conditions` vypíná výchozí podmínku filtru, stejně jako `filter[jméno]=`
  v adrese. Hodnota podmínky je tatáž, jakou frontend posílá v adrese
  (výběr čárkami, `empty`/`not_empty` s `1`). `columns` je `null`, nebo
  rozdíl proti výchozím sloupcům jako u osobního výběru
  (`{shown, hidden}`); `sort`, `search` a `per_page` mohou být `null`
  = výchozí výpisu.
- **Pohled používá frontend, ne backend:** načte `table-views`, vybere
  výchozí a požádá o výpis s jeho parametry. Backend výpisu sám nic
  nedoplňuje, takže adresa vždy říká celý stav a výpis bez filtru jde
  vyžádat i s výchozím pohledem.
- **Sloupce:** pohled je nese jen tehdy, když je čtenář při uložení
  přibalí. Pohled bez sloupců nechává osobní výběr; pohled se sloupci má
  přednost, dokud je vybraný, a změna sloupců ho jen označí jako
  změněný — uloží se až uložením pohledu.
- **Ověření:** při uložení se obsah porovná s tím, co výpis čtenáři
  deklaruje, a co výpis nenabízí, odpoví 422. Při čtení se totéž
  vynechá a odpověď to vyjmenuje v `dropped` (`{kind, name, label}`);
  pohled se nezahazuje. Kontrolu hodnoty filtru mají výpis i pohled
  společnou (`Filter::refusal()`); výběr přijde jen o možnosti, které
  už nenabízí, a podmínka až o poslední. Pohled nikdy výpis nerozšíří:
  jsou to tytéž parametry, které jdou přes autorizovanou routu výpisu.
- **Kdo co smí** (`TableViewPolicy`): číst pohledy smí, kdo smí číst
  výpis (`viewAny` modelu výpisu); uložit vlastní smí každý takový čtenář.
  Vlastní pohled mění a maže vlastník; cizí soukromý pohled pro ostatní
  neexistuje (404). Veřejný pohled — zveřejnit, změnit, skrýt, smazat
  i nastavit jako výchozí pro všechny — smí jen čtenář s právem staré
  verze na uložené filtry (`filter_queries.edit`, `.delete`), i vlastník.
  `meta.actions` říká, zda čtenář smí ukládat (`create`) a zveřejňovat
  (`publish`); každý pohled nese své `actions` (`update`, `delete`).
- **Výchozí:** při otevření výpisu bez parametrů platí vlastní výchozí
  pohled (dokud ho čtenář vidí), jinak veřejný výchozí, jinak výpis bez
  filtru; odpověď ho dává v `meta.default_view`. Vlastní výchozí patří
  čtenáři (`table_view_defaults`), takže si jeden veřejný pohled může
  vybrat víc lidí. Veřejný výchozí je na výpis nejvýš jeden; nový
  nahradí starý. Skrytý pohled přestane být výchozím pro ostatní,
  smazaný pro všechny.
- Jméno pohledu je jedinečné mezi pohledy téhož vlastníka a výpisu.
  Současná úprava téhož pohledu: platí poslední uložení (pohledy nejsou
  formuláře formulářové vrstvy, ochrana `If-Match` z F4.16 se na ně
  nevztahuje; kdyby byla potřeba, je to samostatný úkol); kolize jmen
  nebo dvou veřejných výchozích odpoví 409.
- Poslední použitý stav filtrů, hledání a řazení se neukládá (žádný
  koncept).
- Uložené filtry staré verze (`filter_queries`) se převádí do pohledů
  při převodu databáze; řádek starého filtru (pole, operátor, hodnoty)
  je jedna podmínka, mapování pole a operátoru na filtr a operaci vzniká
  s portem daného výpisu. Vypnuté řádky (`on = 0`) se nepřenáší. Stará verze nemá u filtru vlastníka a její
  výchozí filtr platí všem, proto z nich vznikají veřejné pohledy bez
  vlastníka; ty zůstávají veřejné.
  Uložený filtr, který se na typy převést nedá, převod vypíše a nepřenese.

  Operátor staré verze je číslo; na operaci nové vrstvy se převádí takto
  (zbytek jejího popisu je v `helpers/callback.php` a `Filter_form`
  staré verze):

  | kód | stará verze | operace |
  | :---: | --- | --- |
  | 1 | obsahuje | `contains` |
  | 2 | neobsahuje | `not_contains` |
  | 3 | rovná se (`LIKE`, bez ohledu na velikost písmen) | `is` u textu, `eq` u čísla a data |
  | 4 | nerovná se (`NOT LIKE`) | `is_not`, `neq` |
  | 5 | rovná se (`=`) | `is`, `eq` |
  | 6 | nerovná se (`!=`) | `is_not`, `neq` |
  | 7 | menší než | `lt` |
  | 8 | menší nebo rovno | `lte` |
  | 9 | větší než | `gt` |
  | 10 | větší nebo rovno | `gte` |
  | 11 | bit je nastavený | zatím žádná |
  | 12 | bit není nastavený | zatím žádná |
  | 13 | adresa patří do podsítě | `in` u `Filter::network` |
  | 14 | adresa nepatří do podsítě | zatím žádná |
  | 15 | prázdné | `empty` |
  | 16 | neprázdné | `not_empty` |

  Kódy 3 a 5 (a 4 a 6) se liší jen tím, jak MySQL porovnává; nová
  vrstva hledá text vždy bez ohledu na velikost písmen a diakritiku,
  takže obě čísla vedou na tutéž operaci.

## Mobilní karta

Na úzké obrazovce frontend kreslí řádek jako kartu. Které sloupce ji
tvoří, říká tabulka:

```php
protected function mobile(): Mobile
{
    return Mobile::card(title: 'title', identifier: 'id')
        ->badges('state')->lines('type_name', 'create_date');
}
```

Tabulka bez `mobile()` se na telefonu kreslí jako seznam prvních sloupců.

Karta jsou výchozí sloupce telefonu. Název a číslo záznamu na ní zůstávají
vždy, štítky a řádky ukazují, co je podle výběru uživatele vidět (oddíl
Sloupce). Sloupec karty proto nesmí být `hiddenByDefault()` a název
a číslo karty nesmí být `hideable()` — obojí hlídá `AssertsTable`.

## Co výpisy zatím neumí

Stará verze to má, žádný dosud převedený výpis to nepotřebuje. Navrhne se
nad prvním, který ano — zápis sem a schválení zadavatelem dřív, než se
použije:

| co | kde hlavně |
| --- | --- |
| export výpisu (CSV) | členové, finance |
| součty pod sloupci | finance |
| seskupování řádků | monitoring |
| upravitelné buňky (`form_field`, 29 použití) | porty, práce |

## Testy výpisu

- Popis odpovídá schématu `tableMeta`, řádek schématu své Resource.
- Řazení podle každého `sortable` sloupce, hledání, každý filtr.
- Neznámý sloupec, filtr nebo `per_page` mimo nabídku odpoví 400.
- Akce bez práva v `meta.actions` chybí; řádek, u kterého akce neplatí,
  ji v `actions` nemá.
- Sloupec za právem čtenář bez práva nedostane ani v popisu, ani
  v řádcích.
- Každý sloupec, filtr a akce má popisek v `cs` i `en`.
