# Uživatelé (`/app/v1/users`)

| adresa | controller | autorizace (`UserPolicy`) |
| --- | --- | --- |
| `GET users` | `UserController@index` (`UserTable`) | `viewAny` |
| `GET users/{user}` | `UserController@show` (`UserPageResource`) | `view` |
| `GET users/{user}/edit`, `PUT users/{user}` | `UserController@edit`, `update` (`UserForm`) | `update` |
| `GET members/{member}/users/create`, `POST members/{member}/users` | `MemberUserController` (`NewUserForm`) | `MemberPolicy::createUsers` |
| `GET members/options` | `MemberOptionController@index` | `MemberPolicy::viewOptions` |
| `GET users/{user}/archival/create`, `DELETE users/{user}` | `UserArchivalController`, `UserController@destroy` | `delete` |
| `PUT users/{user}/restoration` | `UserRestorationController@update` | `restore` |
| `DELETE users/{user}/permanently` | `UserDeletionController@destroy` | `forceDelete` |
| `GET users/{user}/password/edit`, `PUT users/{user}/password` | `UserPasswordController` (`PasswordForm`) | `editPassword` |
| `GET users/{user}/application-password` | `UserApplicationPasswordController@show` | `viewApplicationPassword` |
| `GET …/application-password/edit`, `PUT …/application-password` | `UserApplicationPasswordController` | `editApplicationPassword` |
| `GET users/{user}/contacts` | `UserContactController@index` | `viewContacts` |
| `GET …/contacts/create`, `POST …/contacts` | `UserContactController` (`ContactForm`) | `createContact` |
| `GET …/contacts/{contact}/edit`, `PUT`, `DELETE …/contacts/{contact}` | `UserContactController` | `ContactPolicy::update`, `delete` |
| `PUT …/contacts/{contact}/verification` | `ContactVerificationController@update` | `ContactPolicy::verify` |
| `GET users/{user}/private-contacts` | `UserPrivateContactController@index` | `viewPrivateContacts` |
| `GET users/{user}/ssh-keys` a zápisy nad ním | `UserSshKeyController` (`SshKeyForm`) | `viewKeys`, `createKey`, `UsersKeyPolicy` |
| `GET users/{user}/comments` | `UserCommentController@index` | `viewParts` |
| `GET users/{user}/administered-devices`, `…/engineered-devices` | `AdministeredDeviceController`, `EngineeredDeviceController` | `viewDevices` |
| `GET users/{user}/activities` | `UserActivityController@index` | `viewHistory` |

## Kdo co smí

- O uživateli se rozhoduje v organizaci jeho člena (`UserTenants`). Kdo
  v organizaci jen pracuje (má v ní roli, člen je jinde), je v ní **host**:
  čtenář vidí jeho jméno a přihlašovací jméno (`guest: true`), nic víc.
  Uživatele bez člena vidí a mění jen on sám.
- Právo `.own` platí pro uživatele stejného člena, ne jen pro sebe. Stará
  verze v `contacts/add` porovnávala ID uživatele s ID člena.
- Co pouští do účtu (heslo, přihlašovací jméno, aplikační heslo, SSH klíč,
  e-mail), smí měnit jen ten, kdo má aspoň taková oprávnění jako
  vlastník účtu (`TenantPermissions::covers`). Stará verze hlídala jen
  heslo skupiny administrátorů.
- Vazba kontaktu a klíče na uživatele je v adrese: cizí kontakt nebo klíč
  pod adresou uživatele odpoví 404.

## Stránka uživatele

Základ nese osobu, člena s adresou a hlavními kontakty, role a
`sections`, části stránky mají každá svou adresu. Role vidí každý, kdo smí
stránku otevřít, jako ve staré verzi. Komentář je za svým
právem a jinak v odpovědi chybí. Aplikační heslo je uložené v čitelné
podobě (čte ho RADIUS), takže ho žádná odpověď nenese kromě
`GET users/{user}/application-password` s `Cache-Control: no-store`.

## Hesla

- Vlastní heslo, nebo cizí jen s právem `.own`, chce současné heslo; pět
  špatných pokusů ho na pět minut zavře (`CurrentPassword`).
- S plným právem jde cizí heslo zadat, nebo nechat vygenerovat na jedno
  použití; ukáže se jednou, v odpovědi zápisu.
- Změna hesla odhlásí uživatele všude kromě sezení, ve kterém ji udělal
  (`EndSessions`).

## Kontakty

- Změněná hodnota je jiný kontakt: starý se odpojí (a zmizí, když ho nemá
  nikdo jiný), nový není ověřený, pokud tutéž adresu nemá ověřenou už někdo
  jiný. Poznámka a přeposílání pošty zůstanou.
- Poslední telefon nebo e-mail smaže jen čtenář
  s `users.additional_contacts_admin_delete.delete`, jinak 409.
- Ručně jde ověřit jen neověřený e-mail, jen cizí a jen s plným právem
  (ne `.own`): vlastní ověří odkaz v e-mailu.
- Soukromé kontakty (`private_users_contacts`) se jen čtou a stránka je
  nabídne, jen když nějaké jsou; jejich editor odešel s telefonními fakturami.
  Stará verze je ukázala tomu, kdo je směl přidávat, a jen se zapnutými
  telefonními fakturami; tady rozhoduje právo je vidět.

## Archivace

Archivovat jde jen uživatele, který nemá vyšší oprávnění než čtenář
(`TenantPermissions::covers`).
Hlavní uživatel se archivuje, vrací a maže jen se svým členem. Archivaci
zastaví zařízení, jejich správa a servis, práce a role v jiné organizaci;
kontakty ne (stará verze kvůli nim mazání odmítla). Přihlašovací jméno
zůstane obsazené. Trvalé smazání zastaví vše z `WhatHoldsUsers`,
i v jiné organizaci; zpráva takové záznamy nejmenuje.

## Co přijde s jinou agendou

- Zvláštní právo jen na poznámku kontaktu (`User_contacts_Controller`) se
  nepřenáší: v kopii produkce ho nemá žádná skupina a není ani v katalogu.
- Odkazy na oblíbené stránky, zařízení, práce, výkazy, žádosti a přihlášení
  uživatele, odkaz role na `aro_groups/show`, úprava rolí
  (`aro_groups/edit_user`) a přidávání a odebírání
  správy zařízení.
- Úprava a mazání komentářů, odeslání e-mailu a SMS, ověřovací a uvítací
  zpráva.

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
- Filtry našeptávají hodnoty jako stará verze, kontakty také.
- Výpis se ukáže hned, bez skrytí do prvního filtru.
- Nepřenáší se export kontaktů (vCard) a řádkové akce „zařízení"
  a „práce" — přibudou se svými cíli.
- Heslo ani aplikační heslo výpis neposílá (stará verze četla `SELECT u.*`).
