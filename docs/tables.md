# Výpisy a akce

Závazný popis výpisů `/app/v1` a akcí, které backend nabízí. Backend říká,
co výpis ukazuje, jak se filtruje a co se s řádkem smí dělat; frontend to
jen vykreslí. Vrstva stojí od úkolu F4.10 (členská stránka); ostatní
výpisy přijdou v F4.12, pohledy v F4.13, smazané záznamy v F4.14 — pro ně je tenhle
soubor zadání.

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
            Column::badge('state')->options(TicketState::class)->sortable(),
            Column::text('type_name')->sortable(by: 'type'),
            Column::text('title')->sortable()->searchable(),
            Column::text('comment')->searchable()->hiddenByDefault(),
            Column::datetime('create_date')->sortable(),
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
        "searchable": false, "visible": true,
        "options": [ { "value": 2, "label": "Řeší se", "tone": "warning" } ] },
      { "name": "title", "label": "Název", "type": "link", "sortable": true,
        "searchable": true, "visible": true,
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
                "lines": ["member_name", "create_date"] }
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

- Popisek sloupce i filtru se bere z `{agenda}.fields.{name}` — týž klíč
  jako pole formuláře. Popisky možností štítku dává výčet (`label()`,
  `tone()`).
- Odkaz (`link`) míří na zdroj a id; kterou stránkou frontend zdroj
  kreslí, ví frontend. Čtenáři, který záznamy cílového zdroje číst nesmí,
  tabulka sloupec deklaruje jako `text`.
- `->sortable()` a `->searchable()` smí mít jen sloupec, který databáze
  umí řadit a prohledat. Sloupec počítaný nebo přeložený se řadí podle
  jiného sloupce zápisem `->sortable(by: 'type')`.
- `->hiddenByDefault()` posílá `visible: false`; uživatel si sloupec
  zapne.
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
  `searchable` sloupcích bez ohledu na velikost písmen.
- Chování filtru určuje jeho typ; uživatel operátor nevybírá:

| `Filter::…` | adresa | hledá |
| --- | --- | --- |
| `text` | `filter[title]=wifi` | obsahuje |
| `select` | `filter[state]=1,2` | je jedno z |
| `boolean` | `filter[locked]=1` | je / není |
| `number` | `filter[price_from]=100&filter[price_to]=500` | rozsah, každá mez zvlášť |
| `date` | `filter[create_date_from]=2026-01-01&filter[create_date_to]=…` | rozsah, každá mez zvlášť |
| `network` | `filter[ip_address]=10.0.0.0/24` | adresa je v síti |
| `empty` | `filter[comment_empty]=1` | je / není prázdné |

- Meze rozsahu jsou včetně. Čárka odděluje hodnoty jen u `select`;
  u `text` a u hledání je součástí hledaného textu.
- `->default(...)` dá filtru výchozí hodnotu (převody za posledních
  sedm dní); popis ji nese jako `default` a platí, dokud adresa filtr
  neuvede.
- Filtr uvedený bez hodnoty (`filter[state]=`, `filter[price_from]=`,
  `filter[price_to]=`, `filter[state_not]=`) znamená „nefiltrovat": nic
  neomezí, výchozí hodnotu filtru vypne a nikdy neodpoví 400. Bez klíče
  v adrese platí výchozí hodnota. Frontend tak pošle prázdnou hodnotu,
  když čtenář filtr s výchozí hodnotou zruší.
- `select` s deklarovanými `options` bere jen hodnoty, které nabízí;
  jiná hodnota odpoví 400. Hodnota, která není skalár, odpoví 400 vždy.
  `select` bez `options` bere jen celá čísla (nejvýš 18 číslic, jinak
  400) — sloupec za ním je typicky cizí klíč; filtr nad textovým
  sloupcem to řekne `->ofText()` a bere pak jakýkoli skalár.
- `number` bere celé nebo desetinné číslo (nejvýš 30 číslic před
  čárkou a 10 za ní, jinak 400). Mez mimo rozsah sloupce se neořezává:
  porovná se, jak je, takže `filter[priority_from]=99999999999` nenajde
  nic.
- `page` je kladné celé číslo o nejvýš devíti číslicích, jinak 400;
  stránka za koncem výpisu je prázdná.
- `empty` bere za prázdné `NULL` i prázdný řetězec; zápor (`_not`)
  u `text`, `select` i `network` řádky bez hodnoty ponechá.
- Filtr podle sloupce za právem se čtenáři bez práva nedeklaruje, takže
  v adrese odpoví 400 jako každý neznámý.
- Zápor a přesnou shodu filtr nabízí jen tam, kde to tabulka povolí:
  `->negatable()` přidá adresu `filter[state_not]=…` a přepínač „není",
  `Filter::text('login')->exact()` hledá celou hodnotu. Popis nese
  `negatable: true`, resp. `match: "exact"`.

## Stránkování

Velikost stránky a nabízené možnosti určuje tabulka (`$perPage`,
`$perPageOptions`). `?per_page=` mimo nabídku odpoví 400. Výchozí řazení
(`$defaultSort`) končí jednoznačným sloupcem.

## Akce

**Co se smí dělat, říká backend.** Akce je deklarovaná na tabulce (nebo
na Resource detailu) a frontend ji jen nakreslí a provede.

| klíč | význam |
| --- | --- |
| `name` | jméno akce, `snake_case` |
| `label` | přeložený text, z `{agenda}.actions.{name}` (společné akce z `tables.actions.{name}`) |
| `icon` | klíč z výčtu `Icon`; frontend má ke každému klíči ikonu a pro neznámý klíč náhradní |
| `scope` | `table` (tlačítko nad výpisem), `row` (u řádku), `record` (na detailu) |
| `kind` | `navigate` — přejít na stránku · `form` — otevřít formulář popsaný na `uri` · `request` — poslat `method` na `uri` · `download` — stáhnout z `uri` |
| `to` | jen `navigate`: `{resource, id}` pro stránku záznamu, nebo `{resource, query}` pro výpis jiné agendy s filtrem (`{"resource": "devices", "query": {"filter[user_id]": "{id}"}}`). Kterou stránkou frontend zdroj kreslí, ví frontend. |
| `uri` | adresa pod `/app/v1`. Hodnoty nadřazeného záznamu doplní backend; z řádku se doplní `{klíč}`, vnořená hodnota `{redirection.message_id}`, vždy zakódovaně pro adresu |
| `method` | jen `request`: `POST`, `PUT` nebo `DELETE` |
| `target` | `page` (výchozí), `dialog`, `new_tab` |
| `after` | co po úspěchu: `reload` výpisu, `open_record` (přejít na vzniklý záznam), `none` |
| `confirm` | přeložená otázka, na kterou se frontend zeptá před provedením |
| `tone` | `primary` u hlavní akce výpisu, `danger` u akce, která ničí; pořadí akcí je pořadí deklarace |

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
- Kam se formulář akce odešle, říká popis formuláře (`meta.submit`).
- Hodnotu, která patří k výpisu jako celku (člen je na bílé listině),
  nese `meta.summary` — seznam `{name, label, value, tone}`.
- Standardní akce mají hotové zápisy: `Action::create()`, `show()`,
  `edit()`, `delete()`, `restore()`. Vlastní:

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

## Smazané záznamy

- `destroy` maže měkce u každého modelu se `SoftDeletes`.
- Výpis smazané neukazuje. Tabulka s `->withTrashedFilter()` nabídne
  filtr `filter[trashed]=with|only` čtenáři, kterému Policy dovolí
  `viewTrashed`; bez práva filtr deklarovaný není, takže v `meta.filters`
  chybí a v adrese odpoví 400.
- Řádek nese `deleted_at`; smazaný řádek má z akcí jen `restore`
  (a `show`), pokud je Policy dovolí.
- Obnovení je `PUT {zdroj}/{id}/restoration` → Policy `restore`,
  controller `{Model}RestorationController@update`. Routy `show`
  a `restoration` nesou `->withTrashed()`. Obnovení záznamu, jehož
  jedinečnou hodnotu mezitím dostal jiný, odpoví 409.
- Trvalé smazání přes `/app/v1` není.

## Uložené pohledy

Pohled je uložený stav výpisu pod `meta.key`: řazení, filtry, hledání,
viditelné sloupce a velikost stránky. Stav výpisu je celý v adrese, takže
pohled drží tutéž sadu parametrů.

| adresa | k čemu |
| --- | --- |
| `GET table-views?table=tickets` | pohledy, které čtenář vidí: vlastní a sdílené |
| `POST table-views` | uložit pohled |
| `PUT table-views/{view}` | přejmenovat, změnit, nastavit jako výchozí |
| `DELETE table-views/{view}` | smazat |

- Viditelné sloupce jsou v adrese výpisu jako `columns=id,title,state`;
  sloupec mimo deklaraci odpoví 400.
- **Pohled používá frontend, ne backend:** načte `table-views`, vybere
  výchozí a požádá o výpis s jeho parametry. Backend výpisu sám nic
  nedoplňuje, takže adresa vždy říká celý stav a výpis bez filtru jde
  vyžádat i s výchozím pohledem.
- Uložený obsah pohledu: `{v: 1, sort, filter, search, columns, per_page}`.
- Tabulka `grid_views` se přejmenuje na `table_views`, sloupec `grid_id`
  na `table` (hodnota `meta.key`). `meta.key` je jedinečný na třídu
  tabulky: výpis tiketů člena (`members.tickets`) a výpis všech tiketů
  (`tickets`) jsou dva klíče.
- Číst pohledy tabulky smí, kdo smí číst její výpis.
- Každý si ukládá vlastní pohledy. Čtenář s právem na správu veřejných
  pohledů smí pohled označit jako veřejný (vidí ho všichni) a jako
  veřejný výchozí.
- Při otevření výpisu bez parametrů platí: vlastní výchozí pohled, jinak
  veřejný výchozí, jinak výpis bez filtru. Jako vlastní výchozí jde
  nastavit i veřejný pohled.
- Poslední použitý stav se neukládá (žádný koncept).
- Pohled se při použití ověří proti dnešní deklaraci tabulky: sloupec
  nebo filtr, který už neexistuje nebo na něj čtenář nemá právo, se
  z pohledu vynechá.
- Uložené filtry staré verze (`filter_queries`) se převádí do pohledů
  při převodu databáze; mapování pole a operátoru na typ filtru vzniká
  s portem daného výpisu. Stará verze nemá u filtru vlastníka a její
  výchozí filtr platí všem, proto z nich vznikají veřejné pohledy.
  Uložený filtr, který se na typy převést nedá, převod vypíše a nepřenese.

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

## Co výpisy zatím neumí

Stará verze to má, žádný dosud převedený výpis to nepotřebuje. Navrhne se
nad prvním, který ano — zápis sem a schválení zadavatelem dřív, než se
použije:

| co | kde hlavně |
| --- | --- |
| export výpisu (CSV) | členové, finance |
| součty pod sloupci | finance |
| seskupování řádků | monitoring |
| hromadné akce nad vybranými řádky | členové (hromadné schválení) |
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
