# Jak převést kontrolu práva

Ve fázi 4 se nejvíc chyb našlo v právech. Pro každou kontrolu staré verze
projdi tyto otázky a odpověď zapiš do soupisu agendy
(`docs/port-playbook.md`, krok 1).

Kontrola není jen `acl_check_*`: patří sem i `condition::…` a `module::e`
u tlačítek, `is_user_in_aro_group` a u souborů
`file_cat_acl_check_*` a `file_acl_check_*` (vlastní práva kategorií
a jednotlivých souborů).

1. **Co kontrola volá.** `acl_check_view('Members_Controller', 'members', $id)`
   je sekce, hodnota a **čí** záznam to je. Jméno v katalogu najdeš
   v `docs/permissions/README.md`; sekce rozlišuje stejná slova
   (`members.*` a `notifications.members.*`).
2. **Čí ID předává.** Třetí parametr je **ID člena**; bez něj platí jen právo
   „všechny“. Kde stará verze předá ID uživatele, je to chyba. Kde nepředá
   nic, je to u záznamu bez vlastníka (město, VLAN) správně, u záznamu člena
   ověř, jestli `.own` nemělo platit.
3. **Co znamená vlastní.** `.own` platí pro záznamy téhož člena, ne jen
   přihlášeného uživatele. U záznamu bez vlastníka (VLAN) `.own` nic nedává.
4. **Je právo v katalogu a má ho někdo?** Kontrola práva, které neexistuje,
   vždy odmítne; tlačítko za ní nikdo nikdy neviděl. Ověř to spuštěním
   podmínky a spočítáním rolí v kopii produkce, ne čtením.
5. **Odpovídá právo tomu, co metoda dělá?** Metoda bez kontroly, nebo jen se
   schovaným odkazem, dostane v Policy právo svého tlačítka. Zápis za právem
   číst (`towns/merge_duplicities`; u ulic tatáž metoda chce úpravu) dostane
   právo zápisu. Obojí je odchylka a patří do návrhu.
6. **Co je kromě práva.** Stav záznamu, vypnutý modul a nastavení patří do
   téže metody Policy. Pořadí: právo (403), pak modul a existence (404).
7. **Co smí skrz záznam.** Kdo smí člena, nesmí tím automaticky číst jeho
   účet nebo heslo. Pole a část stránky s vlastním právem mají vlastní metodu;
   co pouští do cizího účtu, chce i `TenantPermissions::covers`.

## Kde to pak leží

- Jméno oprávnění jen v Policy, jedna metoda na jedno rozhodnutí. Routa,
  FormRequest, akce, sloupec i `sections` volají **tutéž** metodu.
- Nové právo (`….view_archived`, `….restore`, `….delete_permanently`) přibývá
  v `database/seeders/data/permissions-decided.php` a převod ho dá rolím
  podle `docs/deleting.md`.
- Ve „Všech organizacích“ se třídní právo ptá v každé čtené organizaci
  (`docs/tenants.md`).

## Test

Každá veřejná metoda Policy má případ: bez práva, s právem „všechny“,
s `.own` u vlastního a u cizího záznamu, s vypnutým modulem, s archivovaným
záznamem. Vzorem je `tests/Feature/Authorization/MemberPolicyTest.php`.
