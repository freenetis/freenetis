# Provozovatelé a vztahy subjektů k nim

**Provozovatel** (`operators`) je subjekt, který vede účty: sdružení, firma
fakturující připojení. **Vztah** (`affiliations`) říká, čím je jiný subjekt
tomu provozovateli: členem, nebo zákazníkem. Tenant může mít provozovatelů
několik; tenant bez financí a života členů nemá žádného. Zavedl je úkol
F4.19.

## Co kde leží

| tabulka | co drží |
| --- | --- |
| `members` | osoba nebo firma: jméno, IČ a DIČ, adresa, zámek, komentář. Visí na ní lidé (`users`) a jejich zařízení, tikety, povolené podsítě, bílá listina |
| `operators` | `member_id` (jedinečný) a `founded_on`; jméno a adresa jsou subjektu |
| `affiliations` | jeden řádek na dvojici subjekt + provozovatel: `kind` (`member`, `customer`), `type` z `enum_types`, přihláška, vstup a vystoupení, vstupní příspěvek, řada a pořadové číslo |
| `operator_default_fees` | poplatek toho, kdo nemá vlastní; ve staré verzi poplatky člena 1 |

- **Provozovateli patří** (`operator_id`, model s `BelongsToOperator`):
  účty, variabilní symboly, poplatky, převody, faktury, převody členství,
  číselné řady kromě řady klíčů a bankovní účty provozovatele. Bankovní
  účet subjektu má `operator_id` NULL.
- **Na vztahu visí** poplatky subjektu (`members_fees`), přerušení
  a převody členství a **kreditní účet** (`accounts.affiliation_id`).
  Variabilní symbol zůstává na účtu.
- **Složené cizí klíče** (`…_same_operator`, `accounts_affiliation_id_same_member`)
  nepustí odkaz mezi záznamy dvou provozovatelů ani účet na vztah jiného
  subjektu. Hlídá je `OperatorKeysTest`. Klíč **nemají** a zápis je musí
  ohlídat sám: `transfers.previous_transfer_id`, `accounts_bank_accounts`,
  `bank_accounts.operator_id` proti `member_id` a poplatek přerušení
  (`membership_interrupts.members_fee_id`) proti jeho vztahu. Variabilní symbol a pořadové číslo
  jsou jedinečné u provozovatele.
- Stav vztahu (`AffiliationState`) se odvozuje z `type`: žadatel (1),
  bývalý (15), jinak aktivní. Další sloupec se stavem není.

## Pravidla

- **Návrat po odchodu otevře tentýž vztah**: druhý pro tutéž dvojici
  databáze nedovolí. Co se dělo dřív, drží převody a auditní záznam. Port,
  který vztah znovu otevře, proto modelu `Affiliation` nejdřív přidá
  `Audited`: přepisuje datum vstupu i vystoupení. Záznamy převedené ze
  staré verze zůstaly u člena, ne u vztahu.
- **Provozovatel nemá vztah sám k sobě.** Zůstává subjektem: jeho lidé,
  zařízení a tikety fungují jako u každého jiného.
- **Bývalý subjekt** (`Member::isFormer()`) je ten, kdo vztah měl a žádný
  už není jiný než bývalý. Zámek přihlášení, odebrání zařízení
  a přesměrování přijdou až tehdy, ne s koncem jednoho z několika vztahů.
- O penězích a členství rozhoduje `AffiliationPolicy`, o osobě
  `MemberPolicy`.
- `BelongsToOperator` vezme při založení provozovatele ze záznamu, na který
  nový odkazuje (`operatorFrom()`: účet, poplatek, vztah). Záznam bez
  takového odkazu ho musí říct sám.

## Životní cyklus členství

Každý krok je akce v `app/Domain/Members/Actions/`, zapisuje se
v transakci a jeho dopad na peníze jde přes souhlas (`docs/forms.md`).

| krok | akce | co udělá |
| --- | --- | --- |
| přijetí | `ApproveApplicant`, `ApproveApplicants` | typ podle nastavení, datum vstupu, kreditní účet, variabilní symbol, role `member_role_id` místo `applicant_role_id`, odemčení, doplatek za připojení před členstvím |
| odmítnutí | `RefuseApplicant` | archivuje člena, jeho uživatele a zařízení; kdo má jiný vztah, přijde jen o žádost |
| ukončení | `EndMembership` | datum v minulosti ukončí hned; dnešní a pozdější jen zapíše a dokončí ho denní příkaz |
| obnovení | `RestoreMembership` | otevře tentýž vztah, zruší datum odchodu i plánovaný převod členství a dostrhne příspěvky za mezeru |
| druhý vztah | `AddAffiliation` | člen nebo zákazník dalšího provozovatele téže organizace; žadatele je nejdřív potřeba přijmout, nebo odmítnout, jinak by se přijetí obešlo (403, a 409, když se žadatelem stal až mezitím) |

- Přihlášení se zamkne a zařízení se odeberou, až když skončí poslední
  aktivní vztah. Obnovení zase odemkne; odebraná zařízení a adresy nevrátí.
- Zámek platí ve všech organizacích, proto se nezamkne ten, jehož uživatel má
  roli i v jiné; odpověď to řekne ve `meta.warnings`.
- `freenetis:memberships:end` běží denně v 00:05: ukončí členství, kterým
  prošel poslední den, a bývalým členům odebere zařízení
  `former_member_auto_device_remove_delay` měsíců po odchodu, když to
  `former_member_auto_device_remove` dovolí. Do auditního záznamu píše bez
  autora.
- Hromadné přijetí doplatek nestrhává; formulář vyjmenuje, koho se týká.

## Co vidí uživatel

- **Jedna osoba je ve výpisu členů jeden řádek**, i s několika vztahy.
  Stav účtu je ten u provozovatele, jehož řádek je; `balances` nese stavy
  u všech a dluh u jiného provozovatele má v buňce značku.
  Řádek bere údaje z hlavního vztahu: aktivní před žadatelem, žadatel před
  bývalým.
- Výpis žadatelů má řádek na žádost, klíč je `affiliation_id`.
- **Jeden provozovatel v tenantu: nic se nemění.** Odpověď klíč `operator`
  nenese a členství stojí mezi základními údaji. Se dvěma přibude ve
  výpisech sloupec a filtr „Provozovatel“ (`TellsOperators`) a na detailu
  karta za každý vztah s vlastním účtem
  (`GET affiliations/{affiliation}/account`).

## Příkazy

```bash
php artisan freenetis:operator:list
php artisan freenetis:operator:create 1234 --founded=2018-05-14
```

`create` udělá z existujícího subjektu provozovatele a založí mu účty
a systémové poplatky (`CreateOperator`); číselné řady ani bankovní účet
nezakládá. Vztah, který subjekt k jinému provozovateli má, mu zůstane.

## Převod ze staré verze

`App\Legacy\Schema\SplitMembers` je jediné místo, které říká, jak se stará
tabulka `members` dělí: člen 1 je provozovatel, každý další dostane vztah
**se stejným id, jako má člen**. Poplatky člena 1 jsou výchozí poplatky
provozovatele. Bez člena 1 převod nezačne (`operator.missing`), ani když ho maže
rozhodnutí.
`freenetis:legacy:verify` měří počty, id i částky obou polovin.

## Zákazníci UnArtel

Lidé typů 103 a 105 jsou zákazníci, kterým fakturuje firma.

1. **První spuštění 2.0.0** převádí jen členskou verzi: mají vztah ke
   sdružení se svým typem a celou historií.
2. **Převod enterprise (fáze 10)** je spáruje se zákazníky firmy: dostanou
   aktivní vztah `customer` k firmě s fakturací a vztah ke sdružení zůstane
   kvůli platbám, jen přestane být aktivní. Označí ho typ; zda nový, nebo
   přejmenovaný UnArtel, rozhodne fáze 10. `AffiliationState::ofType()`
   pak ten typ musí číst jako neaktivní.

## Nerozhodnuto

**Smazání subjektu bez vztahu.** `MemberPolicy::delete` ho dovolí hned,
protože lhůta bývalého člena se ho netýká. V tenantu bez provozovatele to
platí o každém; rozhodne port mazání členů, dřív se akce nenabízí.

**Ke kterému vztahu patří IP adresa.** Tarif, blokování a přesměrování dnes
vychází z člena, kterému patří zařízení. Kdo má vztah ke dvěma
provozovatelům a u jednoho dluží, nemá dnes odpověď na to, kterou adresu
blokovat. Čeká na rozbor případů a současného nastavení; dokud nepadne,
vazba adresy ani zařízení na vztah se nezavádí.
