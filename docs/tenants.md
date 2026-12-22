# Tenanti

Jedna instalace FreenetIS drží data několika **tenantů** (sdružení, firma
s vnitřní sítí, …). Tenant má vlastní síť, subjekty, finance, nastavení
a moduly; role se přidělují v tenantu. Zavedl je úkol F4.18. Kdo v tenantu vede
účty a kdo je jeho členem, říká `docs/operators.md`.

## Tabulky

- `tenant_types` (`name`, `modules`: moduly, které typ nabízí) a `tenants`
  (`slug`, `name`, `tenant_type_id`, `customer_member_id`, `deleted_at`).
- **Data tenanta** mají `tenant_id` (NOT NULL, FK). Model používá
  `App\Models\Concerns\BelongsToTenant`: čte jen tenanty kontextu, nový
  záznam zapíše do tenanta zápisu a `tenant_id` se po založení nemění
  (`TenantMissing::forMove`).
- **Společné** číselníky (RÚIAN, šablony zařízení, překlady, enumy, účtová
  osnova) a **globální** tabulky (uživatelé, role a práva, volba sloupců,
  nástěnka) `tenant_id` nemají. `settings`, `activity_log`, `table_views`
  a `user_favourite_pages` ho mají nullable: NULL je instalace, vlastní
  pohled nebo oblíbená stránka bez tenanta.
- Kam která tabulka patří, říká `docs/schema-baseline/rules.py`
  (`SHARED_TABLES`, `GLOBAL_TABLES`, `OPTIONAL_TENANT`); nová tabulka do
  jedné z množin patří, jinak dostane `tenant_id`. Hlídá to
  `TenantModelsTest` a `BaselineSchemaTest`.
- Jedinečná hodnota dat (IP adresa, tag VLAN, podsíť, klíč) je jedinečná
  **v tenantu**: index `(tenant_id, …)` a `Rule::unique(...)` v kontextu
  tenanta; pořadové číslo a variabilní symbol u provozovatele. Globálně jedinečné zůstávají
  `users.login` a `api_accounts.username`.
- Id záznamů jsou globální: `/vlans/5` je jednoznačné bez tenanta.

## Kontext tenanta

`App\Support\Tenancy\Tenancy` (scoped služba) drží, které tenanty
požadavek **čte** (`visible()`) a do kterého **zapisuje** (`writing()`:
jediný čtený tenant, jinak null). Kontext se mění jen přes ni:

| metoda | kdy |
| --- | --- |
| `within($tenant, fn)` | práce v jednom tenantu |
| `among($tenants, fn)` | čtení přes několik tenantů |
| `about($tenant, fn)` | rozhodnutí o právu v tenantu záznamu, data se nemění |
| `installation(fn)` | bez tenanta: nastavení instalace, práva týmu 0 |
| `everywhere(fn)` | všichni tenanti i archivovaní: `ForgetPerson`, přihlášení |
| `enter($tenant)` | zbytek procesu bez požadavků: seeder, test |

Přepnutí nastaví zároveň tým spatie a proměnné spojení
`freenetis.tenant`, `freenetis.tenants` a po návratu vrátí předchozí
hodnoty, i při výjimce.

**Fronty:** `TenancyServiceProvider` přidá čtené tenanty do Laravel
`Context` při odeslání úlohy a worker je při převzetí nastaví znovu, i na
„žádný“. Platí pro úlohy, notifikace i poštu ve frontě.
**Plánovač:** příkaz nad daty tenantů je prochází přes `within`.

## Řádková pravidla PostgreSQL

Pojistka pod aplikací: každá tabulka s `tenant_id` (kromě tabulek spatie
a `user_favourite_pages`, které patří uživateli) má `ENABLE` + `FORCE ROW
LEVEL SECURITY` a pravidlo `tenant_rows`, které pustí jen tenanty
z `freenetis.tenants` (u nullable tabulek i řádky s NULL). Bez proměnné
nevidí nikdo nic a zápis bez tenanta odmítne databáze.

Pravidla hlídají zapomenutý filtr a ruční dotaz, ne SQL injection: proměnnou
si role aplikace nastaví sama a smí zapisovat i do rolí a práv.

- Aplikace (web, fronty) se připojuje rolí `DB_USERNAME` (vzor
  `freenetis_app`): NOSUPERUSER, NOBYPASSRLS, jen práva k datům. Založí
  ji migrace s heslem `DB_PASSWORD`, pokud se liší od vlastníka schématu.
  **Když se `DB_USERNAME` rovná vlastníkovi, pravidla neplatí** (vlastník
  a superuživatel je obcházejí); `freenetis:init` a `freenetis:tenant:list`
  na to upozorní (`RowRulesHold`).
- Spojení `maintenance` (`DB_MAINTENANCE_USERNAME`, vlastník schématu)
  používají migrace, převod ze staré verze, záloha a obnova, mazání
  auditního záznamu podle doby uchování a příkazy instalace.
- Proměnná se nastavuje `set_config(…, false)` na spojení a znovu po jeho
  obnovení (`ConnectionEstablished`). **PgBouncer v režimu transakcí se
  nepodporuje**: proměnná by se ztratila mezi transakcemi.
- `freenetis:legacy:verify` měří, že převedené řádky patří prvnímu
  tenantu a že žádná tabulka dat tenanta nemá vypnutá pravidla.

## Role a práva

- Tenant je tým spatie (`team_foreign_key = tenant_id`). Role je
  definovaná jednou pro celou instalaci a přiděluje se v tenantu. **Do
  tenanta vstoupí, kdo v něm má aspoň jednu roli.**
- `TenantPermissions` načte práva čtenáře ve všech tenantech jedním
  dotazem na požadavek. `Gate::before` odpovídá v tenantu záznamu, o němž
  Policy rozhoduje, jinak v tenantu zápisu, jinak (pohled „Vše“) ve
  **všech** čtených tenantech: sloupec, filtr či modul, který dovolí jen
  jeden z nich, se ve „Vše“ neukáže. Co se ve „Vše“ jen nabízí (tlačítko
  nového záznamu), stačí v jednom (`Tenancy::inAny`). Uložený záznam, který
  přišel bez `tenant_id`, se posuzuje v tenantu zápisu, jinak se zamítne.
  Jména práv zůstávají jen v Policy.
- **Práva instalace** (tenanti, typy, role, nastavení instalace, záloha)
  se přidělují v týmu **0** a v žádném tenantu neplatí.
- **Správce instalace** má práva v týmu 0; nemusí mít subjekt
  (`users.member_id` NULL). Do dat tenanta se dostane, jen když si v něm
  přidělí roli.
- **Domovský tenant** uživatele je tenant jeho subjektu. Vlastní záznam
  (`$member->id === $user->member_id`) platí jen tam. Přihlášení a session
  hledají subjekt v domovském tenantu bez ohledu na adresu, takže
  zablokovaný člen se nepřihlásí.
- **Host** má v tenantu roli, ale nemá tam subjekt.

Role v tenantu přiděluje `freenetis:tenant:grant`, roli instalace
`freenetis:installation:grant`, oprávnění roli `freenetis:permission:grant`.

## Jak se tenant jmenuje a vypadá

**Uživatel slovo „tenant“ nikdy nevidí: v textech pro něj je to
organizace** (`lang/`, překlady frontendu) a pohled „Vše“ jsou „Všechny
organizace“. „Tenant“ a „Vše“ zůstávají v kódu, příkazech a dokumentaci.

Tenant má barvu (`App\Domain\Tenants\TenantColor`, sedm barev mimo tóny
úspěchu, varování, chyby a informace) a zkratku ze dvou až tří velkých
písmen nebo číslic, jedinečnou v instalaci i mezi archivovanými. Barva se
může opakovat, proto s ní vždy stojí zkratka nebo název. Bez zadání dostane
nový tenant nejméně použitou barvu a iniciály názvu (`TenantMark`); při
přejmenování se nemění.

## Adresa a pohled „Vše“

| kde | s tenantem | „Vše“ |
| --- | --- | --- |
| backend | `/app/v1/t/{slug}/…`, routy `app.t.*` | `/app/v1/…` |
| frontend | `/{lang}/t/{slug}/…` | `/{lang}/…` |

- `ResolveTenant` přečte tenanta z adresy a pošle ho v
  `X-Freenetis-Tenant`. Slug, který čtenáři nepatří (neznámý,
  přejmenovaný, archivovaný, cizí), se čte jako „Vše“: starý odkaz se
  otevře, jen bez tenanta.
- **„Vše“** čte všechny tenanty, kde má čtenář roli. `NarrowTenants` zúží
  routu nad jedním záznamem na tenanta záznamu (Policy, formulář, zápis)
  a výpis na tenanty, kde čtenáři platí práva z `can:` routy.
- **Každý zápis běží v právě jednom tenantu.** Nový záznam ve „Vše“ víc
  tenantů dostane 409, dokud tenant nevybere; formulář proto v meta nese
  `choose_tenant` (tenanti, kam smí) a frontend se zeptá ve formuláři.
  Routa, která záznam ukládá, nese stejné `can:` jako routa formuláře, aby
  se zúžila stejně. Dva záznamy různých tenantů v jedné adrese jsou 404.
- **Výpis ve „Vše“** víc tenantů dostane od tabulkového rámce sloupec
  a filtr „Organizace“ (`App\Http\Tables\Schema\TenantColumn`); tabulka
  je nedeklaruje. Sloupec stojí první, nejde skrýt, má typ `organization`
  a řádek nese slug; filtr se ptá slugem. V jednom tenantu nejsou.
- **Odpověď o jednom záznamu** nese ve „Vše“ víc tenantů hlavičku
  `X-Freenetis-Record-Tenant` se slugem jeho tenanta (`NarrowTenants`).
  Frontend z ní ukáže odznak na detailu i ve formuláři; v jednom tenantu
  hlavička není. Má-li čtenář právo jen v jednom z více tenantů, nese ji
  i formulář nového záznamu a výpis si sloupec „Organizace“ nechá
  (`Tenancy::narrow`).
- Počty v menu a nástěnka sčítají tenanty, každý podle práv čtenáře v něm.
- **Hledání** běží v kontextu tenanta; ve „Vše“ přes čtené tenanty, každý
  podle práv v něm.
- Session nese `tenants` (slug, název, barva, zkratka), `tenant` (zvolený adresou)
  a `home_tenant`. Frontend drží tenanta v adrese dokumentu, nikdy
  v cookie: dvě záložky mohou ukazovat dva tenanty.

**Jeden tenant.** „Vše“ uživatele, který má jediného tenanta, se chová
jako ten tenant: zapisuje do něj, nemá přepínač a odkazy segment nenesou.
Až dostane druhého tenanta, **záložky bez segmentu se otevřou jako „Vše“**.

## Nastavení, moduly, soubory, auditní záznam

- Nastavení patří tenantu, nebo instalaci (`settings-installation.php`:
  záloha, poštovní server, nahrávání, hesla a loginy, adresa, tokeny map,
  démoni, brány, doba uchování auditního záznamu). Ve „Vše“ víc tenantů
  čte klíč tenanta svou výchozí hodnotu a nezapisuje se.
- Modul nabízí typ tenanta a zapíná ho tenant ve svém nastavení. E-mail,
  SMS, API a zapomenuté heslo jsou funkce instalace (`Module::ofInstallation`).
- Soubor leží na disku pod `{tenant}/aa/bb/{sha256}`: stejný obsah se
  slučuje jen v tenantu.
- Záznam auditu nese tenanta svého subjektu, jinak tenanta zápisu; NULL
  u akcí instalace a u změny globálního záznamu (uživatel, vlastní pohled)
  ve „Vše“. Vidí ho jen tento tenant.
- Veřejný výchozí pohled otevírá výpis jen ve svém tenantu; ve „Vše“ se
  žádný nepoužije a zveřejnit tam nejde.
- Veřejný uložený pohled patří tenantu, kde byl zveřejněn (jeden výchozí
  na tenanta); vlastní pohled a oblíbená stránka patří uživateli.

## Správa tenantů

Stránky přijdou s nastavením instalace. Do té doby příkazy:

```bash
php artisan freenetis:tenant:list
php artisan freenetis:tenant:type "Vnitřní síť" --module=networks --module=monitoring
php artisan freenetis:tenant:create vnitrni-sit "Vnitřní síť" --type="Vnitřní síť"
php artisan freenetis:tenant:grant vnitrni-sit novak "Technik"
php artisan freenetis:tenant:edit vnitrni-sit --name="Firemní síť" --slug=firma
php artisan freenetis:tenant:edit firma --color=lime --short=FS
php artisan freenetis:tenant:archive firma
php artisan freenetis:tenant:archive firma --restore
```

Nový tenant začíná výchozími hodnotami nastavení a nikdo v něm nemá roli.
Archivovaný tenant zmizí z přepínače i z „Vše“; jeho data zůstávají.
Uživatel bez role v jiném tenantu se přihlásí, ale nic neuvidí.

Streamovaná odpověď (budoucí export) běží až po `ResolveTenant`, který
kontext vrátil: musí ho nastavit znovu (`Tenancy::within`), jinak nečte nic.

## Vývojová data

`php artisan db:seed` založí dva tenanty (`TenantSeeder`): sdružení
`sdruzeni` typu „Poskytovatel připojení“ a firmu `vnitrni-sit` typu
„Vnitřní síť“ bez financí a života členů. Data sdružení plní jeho seedery
v jeho tenantu (`CustomerSeeder` v něm založí druhého provozovatele se
zákazníky), firmu `FirmSeeder`. Účet `vyvoj` má roli „Vývoj“ v obou,
`host` je zaměstnankyně firmy s rolí „Host“ jen ve sdružení a `spravce`
je správce instalace bez subjektu (`InstallationSeeder`); hesla stojí
v seederech. Test, který tenanty potřebuje, je zakládá sám (`$this->tenant`
z `TestCase`, další `Tenant::factory()`).

## Převod a nová instalace

Převod ze staré verze běží spojením údržby a nahraje vše do prvního
tenanta (`App\Legacy\Import\FirstTenant`): typ „Poskytovatel připojení“
nabízí všechny moduly tenanta, zapínají je převedené přepínače staré
instalace; název je `title` staré instalace, slug `sdruzeni` (jiný dá
`freenetis:tenant:edit`). Role přidělí v prvním tenantu; kdo směl
upravovat skupiny ACL, dostane i práva instalace v týmu 0.
