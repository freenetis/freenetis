# Uživatelé (`/app/v1/users`)

| adresa | controller | autorizace (`UserPolicy`) |
| --- | --- | --- |
| `GET users` | `UserController@index` (`UserTable`) | `viewAny` |

## Výpis všech uživatelů

`UserTable` čte `UsersOverview` a kreslí ho stránka frontendu
`users/show_all`. Proti staré verzi:

- Sloupce ID, celé jméno, přihlašovací jméno a člen; člen je odkaz jen
  pro čtenáře, který smí vypsat členy.
- Celé jméno (`full_name`) skládá `UsersOverview` jako `get_full_name` staré
  verze: tituly před, jméno, prostřední jméno, příjmení, za čárkou tituly za.
  Řadí se podle příjmení, jména a prostředního jména (`name_order`),
  hledá se v něm celé. Stará verze měla jméno a příjmení ve dvou sloupcích;
  zůstávají jako filtry. Stejný sloupec má výpis uživatelů na stránce člena.
- Typ, datum narození a kontakty (e-mail, telefon, Jabber, ICQ) jsou filtry
  bez sloupce, jako ve staré verzi. Kontakt se porovnává s každým kontaktem
  uživatele zvlášť (`EXISTS`): „je" najde jednu adresu celou, zápor
  a „je prázdné" ponechají uživatele, který kontakt nemá.
- Výpis se ukáže hned, bez skrytí do prvního filtru.
- Nepřenáší se export kontaktů (vCard) a řádkové akce „uživatel",
  „zařízení" a „práce" — přibudou se svými cíli. Do té doby je jméno prostý
  text.
- Heslo ani aplikační heslo výpis neposílá (stará verze četla `SELECT u.*`).
