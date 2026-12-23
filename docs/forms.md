# Formuláře

Závazný popis formulářové vrstvy `/app/v1`. Backend formulář popisuje,
frontend ho podle popisu vykreslí a backend odeslaná data podle téhož
popisu ověří. Vrstva stojí od F4.11; předlohou je `VlanForm`. Které typy
polí a deklarace zatím nejsou, říkají oddíly „Typy polí" a „Opakované
řádky": přibudou s prvním formulářem, který je potřebuje.

## Jedna deklarace, dvě čtení

Formulář je třída v `app/Http/Forms/{Agenda}/`, stavební díly (`Form`,
`Group`, `Field`, `FieldType`, `When`, `RuleDescription`, `SchemaCheck`,
`Span`) jsou v `app/Http/Forms/Schema/`. `Repeater` přibude s prvním
formulářem, který ho potřebuje.

```php
final class VlanForm extends Form
{
    protected string $translations = 'vlans';

    public function submit(): array
    {
        $key = $this->model?->getKey();

        return is_int($key) ? ['method' => 'PUT', 'uri' => 'vlans/'.$key] : ['method' => 'POST', 'uri' => 'vlans'];
    }

    protected function schema(): array
    {
        return [
            Group::make('basic')->fields(
                Field::text('name')->rules(['required', 'string', 'min:3', 'max:250']),
                Field::number('tag_802_1q')->stepper()->rules([
                    'required', 'integer', 'between:1,4094',
                    Rule::unique('vlans', 'tag_802_1q')->ignore($this->model?->getKey()),
                ]),
                Field::textarea('comment')->rules(['nullable', 'string', 'max:254']),
            ),
        ];
    }
}
```

Z deklarace se čte:

- **pravidla validace** — trait `App\Http\Requests\Concerns\ReadsForm`
  dá requestu `rules()`, `messages()` a `attributes()` z formuláře, který
  vrátí jeho `form()` (`Store…` bez záznamu, `Update…` se záznamem
  z adresy); `$request->values()` je to, co controller uloží;
- **popis pro frontend** — `FormResource::make(VlanForm::for($vlan))`
  v akcích `create` a `edit`.

Pravidlo se píše jen tady. Request žádná vlastní pravidla polí nepřidává.

## Endpointy

Routy se píšou po jedné (viz `CLAUDE.md`, Routy a controllery).

| adresa | akce | autorizace | odpověď |
| --- | --- | --- | --- |
| `GET vlans/create` | `create` | `->can('create', Vlan::class)` | popis, `data` = výchozí hodnoty |
| `POST vlans` | `store` | `StoreVlanRequest` | 201, `WriteAnswer` |
| `GET vlans/{vlan}/edit` | `edit` | `->can('update', 'vlan')` | popis, `data` = hodnoty záznamu |
| `PUT vlans/{vlan}` | `update` | `UpdateVlanRequest`, `If-Match` | 200, `WriteAnswer` |
| `DELETE vlans/{vlan}` | `destroy` | `ArchiveRequest` (`delete`) | 200, `WriteAnswer` |

Úspěšný zápis odpoví `WriteAnswer`: `data.id` zapsaného záznamu (u členství
id člena, na jehož stránce je), přeložená hláška v `meta.message` a když se
část operace nepovedla, i seznam textů v `meta.warnings`. Frontend ukáže
obojí. Chyba validace je 422 Laravelu, `errors` pod jmény polí; jméno
pole v textu chyby je jeho popisek a vlastní text pravidla je
`{agenda}.validation.{pole}.{pravidlo}`.

Tělo zápisu je JSON. Formulář s polem typu `file` se odesílá jako
`multipart/form-data` (úprava jako `POST` s `_method=PUT`).

## Tvar popisu

```json
{
  "data": { "name": "Management", "tag_802_1q": 10, "comment": null },
  "meta": {
    "groups": [
      {
        "name": "basic",
        "label": "Základní údaje",
        "description": null,
        "columns": 2,
        "collapsed": false,
        "fields": [
          { "name": "name", "type": "text", "label": "Název", "span": 1,
            "required": true, "min_length": 3, "max_length": 250 },
          { "name": "tag_802_1q", "type": "number", "label": "802.1Q tag", "span": 1,
            "required": true, "min": 1, "max": 4094 },
          { "name": "comment", "type": "textarea", "label": "Poznámka", "span": "full",
            "required": false, "max_length": 254 }
        ]
      }
    ]
  }
}
```

- `data` má klíč pro každé pole formuláře. Hodnoty mají tvar z oddílu
  „Tvar hodnot v odpovědi" v `CLAUDE.md`.
- Každé pole patří do skupiny. Formulář bez členění má jednu skupinu.
- `meta.version` nese jen formulář úpravy uloženého záznamu: otisk jeho
  uložených hodnot, který frontend vrací v hlavičce `If-Match` (oddíl
  „Souběžná úprava“).
- `meta.submit` říká, kam se formulář odesílá: `{"method": "PUT",
  "uri": "vlans/7"}`. Frontend adresu neodvozuje.
- Popis nenese nadpis stránky, drobečky ani text tlačítka pro odeslání;
  ty patří stránce.

## Souběžná úprava

Formulář úpravy uloženého záznamu se uloží jen nad tím, s čím se otevřel.
Stará verze tohle nehlídá; je to nové chování.

- **Verze** je `Form::version()`: HMAC (SHA-256 pod klíčem odvozeným
  z klíče aplikace pro tenhle účel, prvních 32 znaků hexadecimálně) hodnot všech polí formuláře, jak je formulář
  otevírá, zamčená a skrytá pole včetně. Počítá se z hodnot, ne
  z `updated_at`, takže pozná i úpravu ze staré verze. Změna sloupce,
  který formulář nemá, verzi nemění. Formulář, který žádný uložený
  záznam neupravuje, verzi nemá (`null`); `ArchiveForm` ji vrací `null`
  výslovně, protože žádné pole záznamu nemění.
- **Kontrola** je v `ReadsForm`, po autorizaci a před validací:
  401/403/404 → 428/412 → 422. Kdo upravovat nesmí, se o verzi nic
  nedozví; zastaralý formulář nedostane chyby hodnot, které už neplatí.
- `If-Match` chybí nebo je prázdná → **428** `{message}`.
- `If-Match: *` uloží nad čímkoliv (RFC 9110), pro skripty a klienty,
  kteří to chtějí vědomě.
- Jinak se verze hledá v seznamu tagů hlavičky (`"…"`, `"…", "…"`),
  porovnává se silně: slabý tag `W/"…"`, tag bez uvozovek nebo
  cokoliv jiného je neshoda.
- **Neshoda → 412**, nic se neuloží. Tělo (`StaleForm`) je odpověď
  `edit`, jak je záznam uložený teď, a důvod:
  `{message, data, meta: {groups, submit, version}}`. Frontend z něj
  formulář sloučí. 412 se neplete s 409, kterou vrací souběh na
  jedinečném indexu.
- Okénko mezi kontrolou a zápisem (milisekundy) se nezamyká; hlídá se
  okénko otevřeného formuláře. Zámek řádku by kontrolu posunul za
  validaci.
- Pole přidané do formuláře při nasazení změní verzi, takže formuláře
  otevřené před nasazením dostanou jednou 412.
- Změna klíče aplikace (i jeho rotace přes `APP_PREVIOUS_KEYS`) změní
  všechny verze, takže otevřené formuláře dostanou jednou 412.
- Kontrolu verze spouští `ReadsForm` z `getValidatorInstance()`. Metoda
  requestu by metodu traitu přebila a `parent::` by vedl rovnou do
  `FormRequest`, takže request, který ji potřebuje, si metodu traitu
  přejmenuje (`use ReadsForm { getValidatorInstance as formValidator; }`)
  a volá `$this->formValidator()`.
  Každý formulář nad uloženým záznamem verzi má, takže každý jeho zápis
  musí `If-Match` poslat; kdo ji nechce, přepíše `version()` na `null`
  jako `ArchiveForm`.
- `meta.version` je v kontraktu od 0.16.0; frontend a backend se
  nasazují spolu.

## Rozložení

- Skupina: `columns` 1 až 3, výchozí 2. `collapsed()` ji vykreslí sbalenou.
- Pole: `span` je počet sloupců (1 až `columns`) nebo `"full"`.
- Backend posílá `span` vždy. Výchozí hodnota podle typu: `textarea`,
  `rich_text`, `select` s `multiple`, `file` a `Repeater` jsou `"full"`,
  ostatní 1. Jinou šířku nastaví `->span(2)` nebo `->span(Span::Full)`.
- Na úzké obrazovce je vždy jeden sloupec; to řeší frontend.

## Komu nový záznam patří

Nový záznam, který musí patřit jedné organizaci, provozovateli, se nejdřív
zeptá a formulář se načte znovu:

- `meta.choose_tenant: [{slug, name}]`: pohled „Všechny organizace“;
  formulář se načte s předponou organizace.
- `meta.choose_operator: [{id, name}]` (`Form::chooseOperator()`): organizace
  má víc provozovatelů; formulář se načte s `?operator=` a `meta.submit.uri`
  ho nese dál. Zápis bez volby odpoví 409.

Organizace se volí první. Kde je na výběr jeden, volba není.

## Popisky a nápověda

Texty překládá backend. Pole je nemá v deklaraci; berou se z překladů
agendy podle `$translations`:

| co | klíč |
| --- | --- |
| popisek pole | `{agenda}.fields.{name}` |
| nápověda pole (volitelná) | `{agenda}.help.{name}` |
| nadpis skupiny | `{agenda}.groups.{name}` |
| popis skupiny (volitelný) | `{agenda}.groups.{name}_description` |

Skupina, která se ve formuláři opakuje pro každý z několika záznamů
(členství u každého provozovatele), má nadpis v deklaraci:
`Group::make('affiliation_2')->label('Členství – Sdružení')`.

Nápovědu, která závisí na nastavení, dá pole samo: `->help($text)`
(nejkratší délka hesla) — nahradí tu z překladu.

Co čtenář nesmí přehlédnout, než uloží, řekne skupina upozorněním:
`Group::…->notice($text, $tone)` (`notices: [{tone, text}]`, tón výchozí
`warning`). Frontend ho nakreslí jako barevný rámeček s ikonou nad poli.

Chybějící popisek pole nebo nadpis skupiny shodí test formuláře.

## Typy polí

| `Field::…` | `type` | hodnota |
| --- | --- | --- |
| `text` (volitelně `->withoutSpaces()`) | `text` | řetězec |
| `number` (volitelně `->stepper()`) | `number` | číslo |
| `textarea` | `textarea` | řetězec |
| `select` | `select` | hodnota |
| `checkbox` | `checkbox` | `true` / `false` |
| `date` | `date` | den `2026-03-01` |
| `coordinates` | `coordinates` | zeměpisná šířka a délka jedním řetězcem `49.0880, 17.8735` |
| `email` | `email` | řetězec |
| `phone($name, $countryField)` | `phone` | národní číslo bez předvolby, jen číslice |
| `password` (volitelně `->strength($level)`) | `password` | řetězec, v `data` vždy `null` |

`withoutSpaces()` je pro hodnoty, které lidé píší po skupinách (PSČ
`763 21`): backend mezery odebere dřív, než hodnotu ověří a uloží.

**Telefon** jsou dvě pole: výběr předvolby (`select` s
`->countries($countries, dialled: true)`) a číslo (`phone`), jehož
`dialled_by` na výběr ukazuje. Možnost výběru nese
`country` (kód vlajky, `cz`) a `phone: {code, trunk, pattern}`: předvolbu,
číslici, která se doma vytáčí před číslem (`0` na Slovensku), a výraz, kterému
národní číslo odpovídá. Frontend podle něj číslo ověří, vložené `+421…` nebo
`00421…` přepne na předvolbu. Backend číslo uklidí (`NationalNumbers::tidy`)
a ověří týmž výrazem (`PhoneOfCountry`). Výběr státu, který předvolbu
neznamená, píše `->countries($countries)` a dostane jen vlajky.

**Heslo**: hodnota se nikdy neposílá ven ani nevstupuje do verze formuláře.
`->strength($level)` (`strength: 3`) nechá frontend sílu hesla ukazovat při
psaní a slabší než požadovaná odmítne; backend ji hlídá týmž hodnocením
(`StrongPassword`). Heslo, které vygeneruje backend, přijde jednou v `meta.one_time_password`
odpovědi zápisu (`app/createdWithPassword`) s `Cache-Control: no-store`.

Tyhle typy stojí. Ostatní z tabulky níž, `->multiple()` a `Repeater`
přibudou s prvním formulářem, který je potřebuje (podle plánu F4.4 až
F4.6):

| `Field::…` | `type` | hodnota |
| --- | --- | --- |
| `url` | `url` | řetězec |
| `ipAddress`, `macAddress` | `ip_address`, `mac_address` | řetězec |
| `richText` | `rich_text` | HTML |
| `select` s `->multiple()` | `select` | seznam hodnot |
| `radio` | `radio` | hodnota |
| `toggle` | `toggle` | `true` / `false` |
| `datetime`, `time` | stejnojmenný | ISO 8601 |
| `file` (volitelně `->multiple()`) | `file` | soubor |
| `hidden` | `hidden` | cokoliv |

Typ a vlastnost nahrazují CSS třídy staré verze (`mac_address`, `number`,
`increase_decrease_buttons`, `toggle_switch`, `wysiwyg`, `main_password`).
Třídy ani styly se neposílají.

Nový typ znamená čtyři věci v jednom úkolu: případ ve výčtu typů tady,
komponentu ve frontendu, úpravu schématu `formMeta` a řádek v téhle
tabulce.

## Možnosti výběru

| zápis | co dostane frontend |
| --- | --- |
| `->options(PortMode::class)` | `options: [{value, label}]` z výčtu, popisky přeložené |
| `->options($pairs)` | `options` z pole `hodnota => popisek` (krátký číselník z tabulky) |
| `->searchVia('towns')` | `options_from: "towns"`; frontend hledá přes `GET /app/v1/towns/options?search=…` |
| `->creatable('towns')` | `create_via: "towns"`; frontend nabídne založení nového záznamu formulářem z `towns/create` |

`creatable` doplňuje `searchVia`: frontend dá vedle výběru tlačítko, které
otevře v okně formulář `GET {zdroj}/create` se stejnými parametry, jaké má
hledání (`options_with`), a nový záznam hned vybere. `POST {zdroj}` proto
vedle zprávy odpoví i `meta.option: {value, label}` (`CreatedOption`).
Formulář deklaruje `creatable` jen čtenáři, který smí `create`. Kde stará
verze měla u výběru `add_button`, tam patří `creatable` také.

Hledané pole posílá vždy i to, co už drží (`selected: [{value, label}]`,
u prázdného pole `[]`), aby to frontend uměl vypsat bez dalšího dotazu.

Hledání závislé na jiném poli se píše parametrem:

```php
Field::select('street_id')->searchVia('streets', with: ['town' => 'town_id'], selected: [$street->id => $street->street])
```

- V popisu je `options_with: {"town": "town_id"}` (parametr => pole);
  bez parametrů klíč chybí. Frontend pošle
  `GET streets/options?town=3&search=…`.
- Dokud pole parametru nic nedrží, frontend nehledá a řekne, které pole
  vyplnit dřív.
- Když čtenář pole parametru změní, frontend závislé pole vyprázdní.
  Backend hodnotu ověřuje proti témuž poli (ulice musí ležet ve zvolené
  obci).
- Hledá se v organizaci záznamu, i když je čtenář v pohledu „Všechny
  organizace“: frontend použije organizaci, kterou přinesla odpověď
  s formulářem. Totéž platí pro `lookup` a `derive_from` níž.
- Hodnotou možnosti může být i podepsaný text místo id: záznam, který
  teprve vznikne uložením (obec z registru adres, `PlaceOffer`).

Hledání možností má vlastní lehkou adresu `GET {zdroj}/options?search=…`,
která vrací jen `[{value, label}]`; popisek skládá backend
(`"12 – Novákovi"`).

- Routa se ptá Policy zdroje na `viewOptions`. Ta dovolí čtenáře, který
  smí výpis zdroje, **nebo smí odeslat některý formulář, který zdroj
  nabízí** — závislost je vypsaná v té jedné metodě:

  ```php
  public function viewOptions(User $user): bool
  {
      return $user->can('viewAny', Town::class)
          || $user->can('create', Member::class)
          || $user->can('create', AddressPoint::class);
  }
  ```

- Odvozené právo otevírá jen možnosti, ne výpis ani detail zdroje.
- Možnosti respektují „vlastní/cizí" stejně jako výpis: čtenář, který smí
  číst jen vlastní záznamy zdroje, dostane v možnostech jen ty.
- Test formuláře ověří pro každé pole se `searchVia`, že čtenář, který
  smí formulář odeslat, smí číst i jeho možnosti.

## Souhlas s dopadem uložení

Zápis, který udělá víc, než formulář říká (přepočte stržené příspěvky),
se nejdřív zeptá.

- Doménová akce dopad spočítá v transakci zápisu. Bez souhlasu vyhodí
  výjimku (`FeesWouldChange`), transakce se vrátí a nic se neuloží.
  Odpověď je **409** `app/confirmAnswer`:
  `{message, confirm: {token, sections: [{title, rows}]}}`. Řádek je
  `{label, count, amount}` (kolik záznamů a kolik peněz dohromady), nebo
  `{label, money: {from, to}}` (částka, která se změní).
- `token` je otisk dopadu (32 znaků hexadecimálně). Souhlas je tentýž
  zápis s hlavičkou `X-Confirm: {token}`. Akce dopad spočítá znovu;
  je-li mezitím jiný, odpoví dalším 409 a frontend se zeptá znovu.
- Bez dopadu se neptá. 409 bez `confirm` je obyčejné odmítnutí.
- Kontrola verze (412) a pravidla (422) jdou před otázkou.
- `message` je věta o tom, co uložení udělá navíc. Nadpis okna a tlačítka
  má frontend obecné. Okno (`ConfirmDialog`) je nad formulářem; zavření
  nic neuloží a rozepsané hodnoty zůstanou.

## Hodnoty, které vyplní něco jiného

| zápis | klíč v popisu | co dělá |
| --- | --- | --- |
| `Field::…->deriveFrom('address-coordinates', ['town' => 'town_id', …])` | `derive_from: {uri, params}` | hodnotu pole řekne backend podle jiných polí |
| `Field::…->fillFrom($uri, $label, $params, $anyOf, $fills)` | `fill_from: {uri, label, params, any_of, fills}` | tlačítko u pole, které načte hodnoty víc polí (ARES) |
| `Group::…->lookup($uri, $label, $fills, $when)` | `lookup: {uri, label, fills, visible_if?}` | hledání nad skupinou, které vyplní víc polí najednou |
| `Group::…->swap($label, $pairs, $when)` | `swap: {label, fields, visible_if?}` | tlačítko, které prohodí hodnoty dvojic polí |

- **`derive_from`**: `GET {uri}?{parametr}={hodnota}` odpoví
  `{value, notice}` (`app/derivedValue`). Frontend se ptá, když čtenář
  některé z polí `params` změní, chvíli po posledním úhozu, a na tlačítko
  u pole. Po změně parametru stará hodnota hned zmizí a nová ji nahradí;
  když se nic nenašlo, zůstane pole prázdné a frontend ukáže `notice`, který řekne proč. Na
  tlačítko se hodnota změní, jen když se nová našla. Bez vyplněných všech
  parametrů se neptá. Co čtenář mezitím napíše do pole sám, má přednost.
  Uložení na běžící dotaz počká (nejvýš 10 s, pole jsou zatím zamčená); když hodnota nepřijde, jednou
  se zastaví a řekne to, další uložení projde bez ní.
- **`fill_from`**: na stisk tlačítka `GET {uri}?{parametr}={hodnota}`
  s vyplněnými poli z `params` odpoví `{values, notice}`
  (`app/filledValues`); `values` je klíč => `{value, label?}`, `fills` říká,
  do kterého pole klíč patří. Tlačítko je dostupné, když je vyplněná některá
  ze sad parametrů v `any_of`. Vyplní se jen klíče, které odpověď nese; bez
  nálezu je `values` `null` a `notice` řekne proč.
- **`lookup`**: `GET {uri}?search=…` od tří znaků odpoví
  `{data: [{label, source, source_label, values}], meta: {notice}}`
  (`app/fieldLookup`). `values` je klíč => `{value, label?}`; `fills`
  říká, do kterého pole klíč patří. Frontend
  hledání kreslí nad prvním polem, které vyplňuje, nabídku dělí podle zdroje
  a `notice` (nedostupná služba) ukáže pod hledáním. Vyplněné hodnoty
  odvozování nespustí, jen kdyby nalezená odvozená hodnota chyběla.
- **`swap`**: prohodí hodnoty i popisky vybraných možností; znovu se
  odvodí jen hodnota, na kterou se frontend ještě ptal.
- Po odmítnuté souběžné úpravě (412) se hodnota odvodí znovu, když spojením
  obou úprav vznikly parametry, které neměl ani čtenář, ani uložený záznam.
- Pole, která tyhle deklarace a `searchVia` jmenují, musí formulář mít;
  jinak spadne už popis (`SchemaCheck`).
- Endpoint, který se ptá cizí služby, má omezený počet dotazů
  (`throttle`) a při výpadku odpoví 200 s `notice`, ne chybou.

Pole, které není sloupcem záznamu, řekne svou uloženou hodnotu samo:
`->stored($value)`. Čte ji `data`, verze formuláře i podmínky. Pole
sdílené víc agendami bere texty odjinud: `->texts('addresses.town_id')`.

## Pravidla, která vidí frontend

Backend ověřuje vždy všechno. Do popisu jde jen to, co frontend umí
zkontrolovat sám při psaní:

| pravidlo Laravelu | v popisu pole |
| --- | --- |
| `required` | `required: true` |
| `min`, `max`, `between` u čísla | `min`, `max` |
| `min`, `max`, `between`, `size` u řetězce | `min_length`, `max_length` |
| `after`, `before` (a `_or_equal`) s pevným datem | `min`, `max` |
| `in`, `Rule::enum()` | plyne z `options` |
| `mimes`, `extensions`, `max` u souboru | `accept`, `max_size` (kB) |
| `confirmed` | `confirmed: true` (frontend přidá pole pro potvrzení `{name}_confirmation`) |
| formát | plyne z typu pole (`email`, `url`, `ip_address`, `mac_address`) |

Všechno ostatní (`unique`, `exists`, vlastní `Rule`, pravidlo závislé na
databázi) zůstává jen na backendu a frontend se o něm dozví z odpovědi 422.

## Podmínky mezi poli

Podmínka říká, kdy pole platí. **Tvar v JSON je převzatý ze staré verze,
chování na backendu je nové** — rozdíly jsou vypsané pod tabulkou.

```json
{ "field": "port_mode", "in": [2, 3] }
{ "field": "permanent", "not_equals": true }
{ "field": "member_id", "empty": true }
{ "all": [ { "field": "type", "equals": 1 }, { "field": "wireless", "equals": true } ] }
{ "any": [ … ] }
```

Operátory: `equals`, `not_equals`, `in`, `not_in`, `empty` (`true` =
pole nic nedrží, `false` = něco drží), a složení `all` / `any`.

| zápis | klíč v popisu | frontend | backend |
| --- | --- | --- | --- |
| `->visibleWhen($when)` | `visible_if` | pole kreslí jen při podmínce a jinak ho neodesílá | mimo podmínku se odeslaná hodnota zahodí a uloží se `null` |
| `->enabledWhen($when)` | `enabled_if` | mimo podmínku je pole zamčené a neodesílá se | odeslaná hodnota se zahodí, uložená zůstává |
| `->readonlyWhen($when)` | `readonly_if` | při podmínce nejde měnit | odeslaná hodnota se zahodí, uložená zůstává |
| `->readonly()` | `"readonly": true` | nejde měnit nikdy | odeslaná hodnota se zahodí, uložená zůstává |
| `->revealWhen($when)` | `reveal_if` | mimo podmínku je schované za rozbalením, odesílá se | validuje se |
| `->rulesWhen($rules, $when)` | `rules_if` | pravidla navíc při podmínce | pravidla navíc při podmínce |

```php
Field::select('tagged_vlan_ids')->multiple()->searchVia('vlans', label: 'name')
    ->visibleWhen(When::field('port_mode')->in([PortMode::Trunk, PortMode::Hybrid])),

Field::date('until')
    ->rulesWhen(['required', 'date'], When::field('permanent')->notEquals(true)),
```

- `rules_if` je seznam `{when, …}`, kde zbytek je pravidlo v popsaném
  tvaru (oddíl „Pravidla, která vidí frontend"), ne řetězec Laravelu:
  `"rules_if": [{ "when": { "field": "permanent", "not_equals": true }, "required": true, "min": 1 }]`.
- `visibleWhen` jde napsat i na skupinu; platí pak pro všechna její pole.
- **Podmínka se vyhodnocuje nad tím, co pole po uložení ponese**, ne nad
  holým tělem požadavku (`Form::settled()`): skryté pole nese `null`, pole,
  které vstup bere, odeslanou hodnotu, a každé jiné uloženou hodnotu (nový
  záznam výchozí). Zamčené pole se neodesílá a podmínka, která se na něj
  ptá, vidí jeho uloženou hodnotu; pole, které vstup nebere, podmínku
  nerozhodne ani tehdy, když ho požadavek přesto nese. Stav pole může
  záviset na jiném, a tak se hodnoty počítají znovu, dokud se nemění.
  Z týchž hodnot vychází `rules()` i `values()`, takže se validace a uložení
  nerozejdou. Frontend počítá totéž (`settledValues` v `when.ts`).
- Podmínka smí jmenovat jen pole formuláře a podmínky, které rozhodují,
  co pole ponese (`visibleWhen`, `enabledWhen`, `readonlyWhen`, i na
  skupině), nesmějí jít v kruhu. Jinak formulář vyhodí `LogicException`
  už při popisu. `rulesWhen` a `revealWhen` se ptát na vlastní pole smějí.
  Stejně dopadne pole, které je ve formuláři dvakrát, a pravidlo, které
  pole z požadavku vyřadí samo (`exclude_*`, `sometimes`, `missing*`):
  takové pole se řekne podmínkou formuláře, jinak by se `rules()`
  a `values()` znovu rozešly.
- Každé pole nese jednu hodnotu. Seznam nebo objekt odeslaný pro pole
  formulář odmítne (422), protože by ho podmínka četla jako „některá
  položka“. Pole s výběrem více hodnot přibude s `->multiple()`.
- Frontend ořezává text na krajích tak jako `TrimStrings` v Laravelu,
  takže podmínky i délky vidí obě strany nad stejným textem.
- Při zakládání nemá zamčené pole uloženou hodnotu; dostane výchozí
  hodnotu z formuláře.
- Zahozená hodnota neprojde validací (pravidlo `exclude`). U pole
  skrytého `visibleWhen` pak `Form::values()` dosadí `null`, takže
  hodnota, která už neplatí, v databázi nezůstane. Controller ukládá
  `$request->values()`, ne holé `validated()`.
- Podmínku vyhodnocuje `When` v PHP a `components/_core/shared/form/when.ts`
  ve frontendu. Obě čtou sdílenou tabulku případů (podmínka, hodnoty,
  výsledek) `contract/app/when-cases.json` ve frontendu; backend má kopii
  v `tests/Contract/when-cases.json` a test hlídá, že se neliší. Případ,
  který přidáš, projde oběma testy. `visibilityUtils.ts` patří staré
  `FormRenderer` a odejde s ní.
- Zaškrtávátko se porovnává s `true` / `false`.
- Porovnává se po převodu na řetězec, `true` jako `"1"` a `false` jako
  `"0"`, na obou stranách stejně. Formulář odeslaný jako multipart posílá
  řetězce a musí dát tentýž výsledek jako JSON.
- Pole, které v hodnotách je a drží `null` nebo `[]`, drží `""`; pole,
  které v nich není, nedrží nic (`equals` neplatí, `not_equals` platí).
  Seznam odpovídá, když odpovídá některá jeho položka. Vybraná možnost
  jako objekt se porovnává podle `id`, jinak podle `value`. Výčet podle
  své hodnoty.

Co je proti staré verzi jinak:

| stará verze | tady |
| --- | --- |
| server vynucuje jen `rules_if` | server vynucuje všech pět: skryté pole maže, zamčené a jen ke čtení nemění |
| `value` jako druhé jméno pro `equals` | jen `equals` |
| podmínka bez `field` platí vždy | podmínka bez `field` je chyba deklarace |
| pole v řádku se adresuje celým jménem (`connected[3]`) | podmínka v řádku se ptá na pole téhož řádku |
| `readonly_if` ve frontendu nikdo nečte | frontend ho čte |

## Opakované řádky

```php
Repeater::make('ports')->min(1)->fields([
    Field::text('name')->rules(['required', 'string', 'max:64']),
    Field::select('mode')->options(PortMode::class)->rules(['required']),
    Field::select('vlan_id')->searchVia('vlans', label: 'name')
        ->visibleWhen(When::field('mode')->equals(PortMode::Access)),
]),
```

- V popisu je `type: "repeater"` s vnořeným `fields`, `min_items`
  a `max_items`.
- Data jsou seznam objektů: `"ports": [{ "name": "ether1", "mode": 1 }]`.
- Pravidla se rozbalí na `ports.*.name`. Chyby přichází pod cestou
  `ports.0.name`.
- Podmínka uvnitř řádku se ptá na pole **téhož řádku**. Na pole formuláře
  mimo řádek se ptá `When::root('type')` (v popisu `"field": "/type"`).

## Co se ze staré knihovny zatím nepřevedlo

Stará `Form_Input` umí víc. Tyhle deklarace nová vrstva nemá a navrhnou se
nad prvním formulářem, který je potřebuje:

| stará deklarace | k čemu | kde hlavně |
| --- | --- | --- |
| `rebuild_on_change` | změna pole přestaví formulář na serveru | `devices/add` |
| `submit_on_change`, `navigate_on_change` | změna pole odešle formulář nebo přejde jinam | filtry, přepínače |
| `connection_picker`, `summary`, `subsection` | zvláštní rozložení polí zařízení | `devices/add` |
| `show_button`, `filter_button` | tlačítko vedle pole | výběry |
| `character_counter` | počítadlo znaků SMS | `sms` |
| `selection_effect`, `reset_on_change`, `default_if`, `label_by`, `check_requires` | změna pole mění jiné pole nebo jeho popisek | různé |
| skupiny možností (optgroup), prázdná první možnost | členění a „nevybráno" ve výběru | výběry |
| `autocomplete`, `auto_select` u textu | našeptávání do textového pole | různé |
| `additional_info`, `follow_redirect` | text u pole, průvodce v okně | různé |
| `Form_Date::infinity()`, `min_date`, `max_date`, `Form_Dateselect`, pravidlo `time_interval` | zvláštnosti dat a časů | členství, výjimky |
| `Form_Group::row()` | pojmenované podřádky ve skupině | zařízení |
| `wysiwyg_simple` vedle `wysiwyg`, `qr_payment` | druhý editor, QR platba | zprávy, platby |
| formáty `ttl`, `domain_name`, `cidr`, `ipv6`, `var_sym`, `byte_size`, `speed_size`, `azimuth`, `digits` | kontrola formátu ve frontendu (`validation/legacyClasses.ts`) | síť, finance |

Postup, když na některou narazíš: přečti její docblock
v `../Freenetis/application/libraries/forge/Form_Input.php` a komponentu,
která ji čte, v `components/_core/shared/forge/` frontendu; navrhni
zápis, klíč v popisu a chování obou stran; **doplň ho do tohohle souboru
a nech schválit zadavatelem dřív, než ho použiješ.**

Formulář, který se obecnou vrstvou popsat nedá, má ve frontendu ručně
psanou stránku a backend mu dává jen `store` / `update` s pravidly
(dnes: změna stavu tiketu, výkazy práce, DNS zóna, porty a VLANy).

## Testy formuláře

- Popis z `create` i `edit` odpovídá schématu `formMeta` (pro VLAN
  `app/vlanForm`).
- Každé pole a skupina má popisek v `cs` i `en`.
- Každé netriviální pravidlo má případ s odpovědí 422.
- Pole skryté podmínkou se uloží jako `null`, ani když je v požadavku.
- Pole zamčené nebo jen ke čtení si po úpravě drží uloženou hodnotu, i
  když požadavek nese jinou.
- `rulesWhen` platí při podmínce a neplatí mimo ni.
