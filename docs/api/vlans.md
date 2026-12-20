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
- Hledání v názvu a tagu a filtry ID, název a tag jsou nové.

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

## Smazání

VLAN se maže doopravdy, jako ve staré verzi; je to řečená výjimka
z archivace do F4.14 (`CLAUDE.md`, Archivace a mazání). Kaskáda smaže
řádky `ifaces_vlans`, i tam, kde byl VLAN pro port výchozí. Nový port
dostává VLAN s tagem 1, a když ho někdo smaže, nedostane žádný. Stará
verze nehlídá ani jedno; zda smazání VLAN, který je někde výchozí,
odmítnout, rozhodne F4.14.

## Co se nepřenáší

- `vlans/remove_from_port` patří rozhraním: odebere VLAN z portu
  a odmítne odebrat portu jeho výchozí VLAN. Přijde s rozhraními jako
  `DELETE ifaces/{iface}/vlans/{vlan}`.
