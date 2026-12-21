# VLANy (`/app/v1/vlans`)

| adresa | controller | autorizace (`VlanPolicy`) |
| --- | --- | --- |
| `GET vlans` | `VlanController@index` (`VlanTable`) | `viewAny` |
| `GET vlans/create` | `VlanController@create` (`VlanForm`) | `create` |
| `POST vlans` | `VlanController@store` | `create` v `StoreVlanRequest` |
| `GET vlans/{vlan}` | `VlanController@show` (`VlanResource`, `VlanActions`) | `view` |
| `GET vlans/{vlan}/devices` | `VlanDeviceController@index` (`VlanDeviceTable`) | `view` |
| `GET vlans/{vlan}/edit` | `VlanController@edit` (`VlanForm`) | `update` |
| `PUT vlans/{vlan}` | `VlanController@update` | `update` v `UpdateVlanRequest` |
| `DELETE vlans/{vlan}` | `VlanController@destroy` | `forceDelete` |
| `GET vlans/{vlan}/activities` | `VlanActivityController@index` (`VlanActivityTable`) | `viewHistory` |

Každá adresa stojí za modulem sítí: čtenář bez práva dostane 403, čtenář
s právem při vypnutém modulu 404 (stará verze odmítá všechny stránky VLAN
bez `networks_enabled`). VLAN nemá vlastníka, varianty `.own` z katalogu
tu nic nedávají. Formulář VLAN je předlohou formulářové vrstvy
(`docs/forms.md`).

## Výpis

`VlanTable` čte `VlansOverview` a kreslí ho stránka frontendu
`vlans/show_all`. Proti staré verzi:

- Sloupce ID, název (odkaz na detail), tag 802.1Q a počet zařízení.
  Řadí se podle tagu, pak podle ID; stránky 25, 50 a 100 (stará verze
  50 bez volby).
- Počet zařízení je jen číslo. Stará verze vypisovala jména zařízení při
  najetí myší, u VLAN, který nese skoro každý port, stovky jmen; seznam
  je na detailu.
- Počet nepočítá archivovaná rozhraní ani archivovaná zařízení, stejně
  jako detail. Ve staré verzi se výpis a detail mohly rozcházet.
- Hledání v názvu a tagu a filtry ID, název a tag jsou nové. Název
  a tag nabízí své hodnoty k výběru
  (`GET vlans/filters/{name|tag_802_1q}/values`, `docs/tables.md`).

## Detail

`GET vlans/{vlan}` nese název, tag, komentář a akce upravit a smazat.
Zařízení jsou vlastní výpis `VlanDeviceTable` (`DevicesOnVlan`):

- Zařízení s aspoň jedním rozhraním na VLAN, bez archivovaných rozhraní
  a zařízení.
- Počet portů a jejich seznam (`ports`): porty, které VLAN nesou, jako
  „Port 3", port bez čísla svým jménem. Frontend seznam otevře klepnutím
  na počet.
- IP adresa je nejnižší adresa kteréhokoli rozhraní zařízení. Stará verze
  brala libovolnou (`GROUP BY` bez agregace, který Postgres nedovolí).
  Řadí se podle adresy jako hodnoty, zařízení bez adresy první, jako
  v MySQL.
- Stará verze zařízení nestránkovala, tady 25, 50 a 100.
- Řádek nikam nevede: zařízení ani IP adresy ještě nejsou portované.

## Historie změn

`GET vlans/{vlan}/activities` je výpis auditního záznamu VLANu
(`docs/activity.md`), i archivovaného. Smí ho čtenář, který smí VLAN
vidět a má `logs.view` (`VlanPolicy::viewHistory`); detail to říká
v `sections.activities`. Stará verze historii VLANu neměla.

- Sloupce kdy, kdo, událost a změny; filtry kdy a událost; stránky 10,
  25 a 50.
- Řádek nese `changed`: u každého změněného pole popisek, starou a novou
  hodnotu (`VlanHistory`: název, tag, komentář), a `note` archivace.

## Formulář a zápis

`VlanForm` má jednu skupinu „Základní údaje":

| pole | typ | pravidla |
| --- | --- | --- |
| `name` | `text` | povinné, 3 až 250 znaků (stará verze `length[3,250]`) |
| `tag_802_1q` | `number` se stepperem | povinné, 1 až 4094, jedinečné mimo vlastní záznam |
| `comment` | `textarea` | nepovinné, nejvýš 254 znaků |

Proti staré verzi:

- Tag je povinný i při úpravě; stará verze ho při úpravě dovolila
  vymazat.
- Tag musí být v rozsahu 1 až 4094, který 802.1Q má. Stará verze brala
  jakékoliv nezáporné číslo. VLAN s tagem mimo rozsah se převede, ale
  nejde uložit, dokud se tag neopraví; předletová kontrola převodu ho
  hlásí jako `vlan.tag_out_of_range`.
- Hláška při obsazeném tagu je `vlans.validation.tag_802_1q.unique`.
- Úprava se uloží jen nad verzí, se kterou se formulář otevřel
  (`If-Match`, `docs/forms.md`, Souběžná úprava); VLAN změněný mezitím,
  i ve staré verzi, odpoví 412 s formulářem, jak je uložený teď.

## Archivace a smazání

Stará verze VLAN maže doopravdy; nová ho archivuje (`docs/deleting.md`).

| adresa | co | Policy | právo |
| --- | --- | --- | --- |
| `GET vlans/{id}/archival/create` | dialog archivace s poznámkou | `delete` | `vlans.vlan.delete` |
| `DELETE vlans/{id}` | archivuje, s nepovinnou `deleted_note` | `delete` | `vlans.vlan.delete` |
| `PUT vlans/{id}/restoration` | obnoví | `restore` | `vlans.vlan.restore` |
| `DELETE vlans/{id}/permanently` | smaže trvale, jen z archivu | `forceDelete` | `vlans.vlan.delete_permanently` |

Archiv vidí jen čtenář s `vlans.vlan.view_archived`; obnova i trvalé
smazání se na něj ptají taky. VLAN si pamatuje, kdo ho archivoval a proč
(`docs/deleting.md`, Kdo a proč), v auditním záznamu.

- Archivace nechává řádky `ifaces_vlans`, takže obnova vrátí VLAN na
  všechny porty, i tam, kde byl výchozí. Trvalé smazání je smaže
  kaskádou jako stará verze.
- Výchozí VLAN portu archivaci ani smazání nebrání; stará verze to
  nehlídá taky (rozhodnuto v F4.14). Nový port dostává VLAN s tagem 1,
  a když je archivovaný nebo smazaný, nedostane žádný.
- Tag je jedinečný mezi VLANy v provozu (částečný index); archivovaný
  ho uvolní. Obnova VLAN, jehož tag mezitím dostal jiný, odpoví 409
  (`vlans.messages.tag_taken`).
- Pro budoucí stránky portů: výběr VLAN archivovaný nenabízí, port ukáže
  archivovaný VLAN jako archivovaný.

## Co se nepřenáší

- `vlans/remove_from_port` patří rozhraním: odebere VLAN z portu
  a odmítne odebrat portu jeho výchozí VLAN. Přijde s rozhraními jako
  `DELETE ifaces/{iface}/vlans/{vlan}`.
