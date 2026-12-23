# Události

Doménová akce oznámí, co se stalo. Kdo na to chce reagovat (notifikace,
přesměrování, později webhook), přidá listener a akci nemění. **Zpráva,
e-mail ani SMS se nikdy neposílá přímo z controlleru nebo akce.**

Dnes události nikdo neposlouchá: notifikace přijdou ve fázi 5.5 a 6.

## Kdy událost vzniká

Když se stane něco, na co může chtít reagovat člověk nebo jiná agenda:
záznam vznikl, změnil stav, skončil, vrátil se. Vodítkem je stará verze:
každé místo, kde posílá zprávu (`Mail_message_Model`, `Message_Model`,
`notify`), zprávu sledujícím (`Watcher_Model`) nebo přepočítává přesměrování
(`reactivate_messages`), má v nové verzi událost.

Uložení formuláře má událost jen tam, kde na něj reagovala stará verze
(`MemberUpdated`: `reactivate_messages`). Jinak změna pole událost nemá
a trvalé smazání z archivu také ne; obojí nese auditní záznam
(`docs/activity.md`). Stav uložený znovu beze změny se neozve.

## Jak se píše

```php
// app/Domain/Members/Events/MembershipEndPlanned.php
final readonly class MembershipEndPlanned extends MembershipEvent
{
    public function __construct(Affiliation $affiliation, public string $lastDay) { … }
}

// v doménové akci, uvnitř její transakce
MembershipEndPlanned::dispatch($affiliation, $leaving->toDateString());
```

- Třída leží v `app/Domain/{Agenda}/Events/`, jmenuje se podle toho, co se
  stalo (`MembershipEnded`), a dědí z `App\Support\Events\RecordEvent`.
- Nese **klíče, ne modely**: `subjectType` (jméno z morph mapy), `subjectId`
  a `causerId` má každá, vlastní údaje přidá jen ty, které z databáze už
  nejdou přečíst nebo podle nich listener rozhoduje.
- `causerId` je tentýž člověk jako v auditním záznamu; `null` je systém.
- Posílá ji akce, ve které se to stane, ne ta, která ji volá: konec členství
  oznámí `CloseMembership`, ať ho spustil člověk, nebo noční úloha.
- **Ozve se až po potvrzení transakce.** Vrácená transakce, zkouška nanečisto
  ani dotaz na souhlas s penězi se neozvou.

## Jak se poslouchá

- Listener na `App\Support\Events\DomainEvent` slyší všechny události,
  listener na jednu třídu jen ji. Na společného předka (`MembershipEvent`)
  poslouchat nejde, Laravel hledá jen třídu a její rozhraní.
- Listener běží **ve frontě** (`ShouldQueue`): změna už je uložená, takže jeho
  chyba nesmí vrátit uživateli chybu. Tenanty dostane úloha sama
  (`docs/tenants.md`).
- Záznam už může být archivovaný nebo pryč; listener s tím počítá.

## Události, které jsou

| událost | kdy | vlastní údaje |
| --- | --- | --- |
| `MemberCreated` | nový člen s hlavním uživatelem | – |
| `MemberUpdated` | uložený formulář člena | – |
| `MemberRestored` | odmítnutý žadatel obnoven z archivu, s uživateli a zařízeními | – |
| `ApplicantApproved` | žadatel přijat | `memberId`, `operatorId` |
| `ApplicantRefused` | žadatel odmítnut | + `isArchived` |
| `AffiliationOpened` | člen má vztah k dalšímu provozovateli | `memberId`, `operatorId` |
| `MembershipEndPlanned`, `MembershipEndCalledOff` | konec naplánován nebo posunut, odvolán | `memberId`, `operatorId`; u prvního `lastDay` |
| `MembershipEnded`, `MembershipRestored` | členství skončilo, pokračuje | `memberId`, `operatorId` |
| `UserAdded` | další uživatel člena | – |
| `UserArchived`, `UserRestored` | uživatel archivován nebo obnoven sám, ne se členem | – |
| `ContactGiven` | uživatel má nový kontakt | `userId` |

## Co je rozhodnuto o notifikacích

Zadavatel, 23. 12. 2026. Návrh vznikne s fází 5.5; do té doby se s tím počítá:

- Rozesílá je jedno místo podle **pravidel**: událost a podmínky určí příjemce
  a kanály. Právo příjemce záznam vidět se ověří při odeslání.
- Pravidla mají dvě úrovně: osobní („co chci dostávat já“) a celé organizace
  („komu co chodí“), druhá má zvláštní právo.
- Některé zprávy vypnout nejde (ověření e-mailu, upozornění na dluh).
- Systémové zprávy patří do centra oznámení. Vnitřní pošta slouží psaní mezi
  lidmi a je zároveň **volitelným kanálem** se stejným obsahem jako e-mail;
  kdo má zapnuté přeposílání pošty i e-mail, dostane e-mail jednou.
- „Sledovat“ jde každý záznam.
- Komentáře, přílohy a export výpisů se píšou jednou pro všechny agendy, a to
  před financemi.

## Testy

Test akce poslouchá `DomainEvent` a porovná, co slyšel, i to, že se vrácený
zápis neozval (`MembershipEventsTest`). `Event::fake()` jen se seznamem tříd:
bez něj vypne i události modelů, a s nimi audit a doplnění tenanta.
