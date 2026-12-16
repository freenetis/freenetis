# Formuláře

Závazný popis formulářové vrstvy `/app/v1`. Backend formulář popisuje,
frontend ho podle popisu vykreslí a backend odeslaná data podle téhož
popisu ověří. Vrstva vzniká v úkolu F4.11; do té doby je tenhle soubor
zadání.

## Jedna deklarace, dvě čtení

Formulář je třída v `app/Http/Forms/{Agenda}/`, stavební díly (`Form`,
`Group`, `Field`, `Repeater`, `When`, `Span`) jsou v `app/Http/Forms/Schema/`.

```php
final class VlanForm extends Form
{
    protected string $translations = 'vlans';

    public function schema(): array
    {
        return [
            Group::make('basic')->columns(2)->fields([
                Field::text('name')->rules(['required', 'string', 'min:3', 'max:250']),
                Field::number('tag_802_1q')->rules([
                    'required', 'integer', 'between:1,4094',
                    Rule::unique('vlans')->ignore($this->model)->withoutTrashed(),
                ]),
                Field::textarea('comment')->rules(['nullable', 'string', 'max:254']),
            ]),
        ];
    }
}
```

Z deklarace se čte:

- **pravidla validace** — `VlanForm::for($vlan)->rules($this->all())`
  v `rules()` obou requestů (`Store…` předá nový model, `Update…` záznam
  z adresy);
- **popis pro frontend** — `FormResource::make(VlanForm::for($vlan))`
  v akcích `create` a `edit`.

Pravidlo se píše jen tady. Request žádná vlastní pravidla polí nepřidává.

## Endpointy

Routy se píšou po jedné (viz `CLAUDE.md`, Routy a controllery).

| adresa | akce | autorizace | odpověď |
| --- | --- | --- | --- |
| `GET vlans/create` | `create` | `->can('create', Vlan::class)` | popis, `data` = výchozí hodnoty |
| `POST vlans` | `store` | `StoreVlanRequest` | 201, `VlanResource` |
| `GET vlans/{vlan}/edit` | `edit` | `->can('update', 'vlan')` | popis, `data` = hodnoty záznamu |
| `PUT vlans/{vlan}` | `update` | `UpdateVlanRequest` | 200, `VlanResource` |

Úspěšný zápis nese přeloženou hlášku v `meta.message`.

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
- `meta.version` u úpravy je otisk uloženého záznamu; frontend ho vrací
  v hlavičce `If-Match` (viz `CLAUDE.md`, Souběžná úprava).
- `meta.submit` říká, kam se formulář odesílá: `{"method": "PUT",
  "uri": "vlans/7"}`. Frontend adresu neodvozuje.
- Popis nenese nadpis stránky, drobečky ani text tlačítka pro odeslání;
  ty patří stránce.

## Rozložení

- Skupina: `columns` 1 až 3, výchozí 2. `collapsed()` ji vykreslí sbalenou.
- Pole: `span` je počet sloupců (1 až `columns`) nebo `"full"`.
- Backend posílá `span` vždy. Výchozí hodnota podle typu: `textarea`,
  `rich_text`, `select` s `multiple`, `file` a `Repeater` jsou `"full"`,
  ostatní 1. Jinou šířku nastaví `->span(2)` nebo `->span(Span::Full)`.
- Na úzké obrazovce je vždy jeden sloupec; to řeší frontend.

## Popisky a nápověda

Texty překládá backend. Pole je nemá v deklaraci; berou se z překladů
agendy podle `$translations`:

| co | klíč |
| --- | --- |
| popisek pole | `{agenda}.fields.{name}` |
| nápověda pole (volitelná) | `{agenda}.help.{name}` |
| nadpis skupiny | `{agenda}.groups.{name}` |
| popis skupiny (volitelný) | `{agenda}.groups.{name}_description` |

Chybějící popisek pole nebo nadpis skupiny shodí test formuláře.

## Typy polí

| `Field::…` | `type` | hodnota |
| --- | --- | --- |
| `text` | `text` | řetězec |
| `email`, `phone`, `url` | stejnojmenný | řetězec |
| `ipAddress`, `macAddress` | `ip_address`, `mac_address` | řetězec |
| `number` (volitelně `->stepper()`) | `number` | číslo |
| `password` (volitelně `->strength()`) | `password` | řetězec, v `data` vždy `null` |
| `textarea` | `textarea` | řetězec |
| `richText` | `rich_text` | HTML |
| `select` (volitelně `->multiple()`) | `select` | hodnota, nebo seznam hodnot |
| `radio` | `radio` | hodnota |
| `checkbox`, `toggle` | stejnojmenný | `true` / `false` |
| `date`, `datetime`, `time` | stejnojmenný | ISO 8601 |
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

Hledané pole u úpravy záznamu posílá i už vybrané možnosti
(`selected: [{value, label}]`), aby je frontend uměl vypsat bez dalšího
dotazu.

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
| `->readonlyWhen($when)`, `->readonly()` | `readonly_if` | při podmínce (nebo vždy) nejde měnit | odeslaná hodnota se zahodí, uložená zůstává |
| `->revealWhen($when)` | `reveal_if` | mimo podmínku je schované za rozbalením, odesílá se | validuje se |
| `->rulesWhen($rules, $when)` | `rules_if` | pravidla navíc při podmínce | pravidla navíc při podmínce |

```php
Field::select('tagged_vlan_ids')->multiple()->searchVia('vlans', label: 'name')
    ->visibleWhen(When::field('port_mode')->in([PortMode::Trunk, PortMode::Hybrid])),

Field::date('until')
    ->rulesWhen(['required', 'date'], When::field('permanent')->notEquals(true)),
```

- `visibleWhen` jde napsat i na skupinu; platí pak pro všechna její pole.
- **Podmínka se vyhodnocuje nad uloženým záznamem překrytým přijatým
  vstupem**, ne nad holým tělem požadavku: zamčené pole se neodesílá
  a podmínka, která se na něj ptá, musí vidět jeho uloženou hodnotu.
  Formulář si ty hodnoty skládá sám (`VlanForm::for($vlan)->rules($this->all())`).
- Při zakládání nemá zamčené pole uloženou hodnotu; dostane výchozí
  hodnotu z formuláře. Skryté pole s výběrem více hodnot se ukládá jako
  prázdný seznam.
- Zahozená hodnota neprojde validací (pravidlo `exclude`). U pole
  skrytého `visibleWhen` pak `Form::values()` dosadí `null`, takže
  hodnota, která už neplatí, v databázi nezůstane. Controller ukládá
  `$form->values($request->validated())`, ne holé `validated()`.
- Podmínku vyhodnocuje `When` v PHP a `visibilityUtils.ts` ve frontendu.
  Obě čtou sdílenou tabulku případů (podmínka, hodnoty, výsledek) uloženou
  u schémat ve frontendu; případ, který přidáš, projde oběma testy.
- Zaškrtávátko se porovnává s `true` / `false`.
- Porovnává se po převodu na řetězec, `true` jako `"1"` a `false` jako
  `"0"`, na obou stranách stejně. Formulář odeslaný jako multipart posílá
  řetězce a musí dát tentýž výsledek jako JSON.

Co je proti staré verzi jinak:

| stará verze | tady |
| --- | --- |
| server vynucuje jen `rules_if` | server vynucuje všech pět: skryté pole maže, zamčené a jen ke čtení nemění |
| `value` jako druhé jméno pro `equals` | jen `equals` |
| podmínka bez `field` platí vždy | podmínka bez `field` je chyba deklarace |
| pole v řádku se adresuje celým jménem (`connected[3]`) | podmínka v řádku se ptá na pole téhož řádku |
| `readonly_if` ve frontendu nikdo nečte | frontend ho musí začít číst (F4.11) |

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
| `fill_from`, `derive_value` | tlačítko nebo změna doplní hodnotu z backendu | `devices/add` |
| `swap_with`, `connection_picker`, `summary`, `subsection` | zvláštní rozložení polí zařízení | `devices/add` |
| `show_button`, `filter_button` | tlačítko vedle pole | výběry |
| `character_counter` | počítadlo znaků SMS | `sms` |
| `selection_effect`, `reset_on_change`, `default_if`, `label_by`, `check_requires` | změna pole mění jiné pole nebo jeho popisek | různé |
| `search_options` s `params` | hledání závislé na jiném poli (ulice podle obce) | adresy |
| skupiny možností (optgroup), prázdná první možnost | členění a „nevybráno" ve výběru | výběry |
| `autocomplete`, `auto_select` u textu | našeptávání do textového pole | různé |
| `additional_info`, `confirm` u odeslání, `follow_redirect` | text u pole, potvrzení před uložením, průvodce v okně | různé |
| `Form_Date::infinity()`, `min_date`, `max_date`, `Form_Dateselect`, pravidlo `time_interval` | zvláštnosti dat a časů | členství, výjimky |
| `Form_Group::row()` | pojmenované podřádky ve skupině | zařízení |
| `wysiwyg_simple` vedle `wysiwyg`, `qr_payment` | druhý editor, QR platba | zprávy, platby |
| formáty `ttl`, `domain_name`, `cidr`, `ipv6`, `var_sym`, `byte_size`, `speed_size`, `azimuth`, `digits` | kontrola formátu ve frontendu (`validation/legacyClasses.ts`) | síť, finance |
| `password_strength` s délkou a úrovní | parametry síly hesla | uživatelé |
| `phone` | normalizace telefonního čísla | kontakty |

Postup, když na některou narazíš: přečti její docblock
v `../Freenetis/application/libraries/forge/Form_Input.php` a komponentu,
která ji čte, v `components/_core/shared/forge/` frontendu; navrhni
zápis, klíč v popisu a chování obou stran; **doplň ho do tohohle souboru
a nech schválit zadavatelem dřív, než ho použiješ.**

Formulář, který se obecnou vrstvou popsat nedá, má ve frontendu ručně
psanou stránku a backend mu dává jen `store` / `update` s pravidly
(dnes: změna stavu tiketu, výkazy práce, DNS zóna, porty a VLANy).

## Testy formuláře

- Popis z `create` i `edit` odpovídá schématu `formMeta`.
- Každé pole a skupina má popisek v `cs` i `en`.
- Každé netriviální pravidlo má případ s odpovědí 422.
- Pole skryté podmínkou se uloží jako `null`, ani když je v požadavku.
- Pole zamčené nebo jen ke čtení si po úpravě drží uloženou hodnotu, i
  když požadavek nese jinou.
- `rulesWhen` platí při podmínce a neplatí mimo ni.
