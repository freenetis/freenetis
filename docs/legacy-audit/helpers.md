# helpers

42 souborů, 14746 řádků. Verdikty a jejich význam popisuje [README](README.md).

| soubor | řádků | verdikt | proč | zdroj |
| --- | ---: | --- | --- | --- |
| `imap_message.php` | 516 | **zahodit** | IMAP → tikety se ruší | 8.2 |
| `imap.php` | 246 | **zahodit** | IMAP → tikety se ruší | 8.2 |
| `feed.php` | 56 | **zahodit** | nikdo ho nevolá (ověřeno hledáním feed:: v application/) | - |
| `callback.php` | 5063 | **zaniká** | 5063 ř. renderování gridů → app/Ui/ a doména | 8.4, 5.14 |
| `form.php` | 589 | **zaniká** | renderování formulářů → app/Ui/ | 8.4, 5.14 |
| `html.php` | 489 | **zaniká** | generování HTML backend přestává dělat | 8.4, 5.14 |
| `status.php` | 361 | **zaniká** | stavové hlášky jsou součást obálky odpovědi | 5.2 |
| `url.php` | 356 | **zaniká** | nahrazuje routing frameworku | 8.4, 5.14 |
| `url_lang.php` | 217 | **zaniká** | jazyk mizí z URL | 4.2, 8.4 |
| `breadcrumbs.php` | 216 | **zaniká** | drobečky jsou metadata odpovědi | 5.2, 5.14 |
| `url_tpath.php` | 170 | **zaniká** | jazyk mizí z URL | 4.2, 8.4 |
| `help.php` | 78 | **zaniká** | nápověda je metadata odpovědi | 5.2, 5.14 |
| `test.php` | 55 | **zaniká** | dvě metody nad dynamickými objekty; s typovaným kódem zanikají | 5.14 |
| `db.php` | 46 | **zaniká** | nahrazuje Eloquent a query objekty | 3.4, 5.14 |
| `date.php` | 1213 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `text.php` | 681 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `valid.php` | 591 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `network.php` | 460 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `condition.php` | 397 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `upload.php` | 293 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `email.php` | 231 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `inflector.php` | 196 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `special.php` | 185 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `file.php` | 178 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `gps.php` | 172 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `server.php` | 167 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `whisper.php` | 154 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `bank.php` | 139 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `module.php` | 113 | **port** | přepínače modulů zůstávají, nově Support/Modules | 5.5 |
| `expires.php` | 112 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `period.php` | 107 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `download.php` | 102 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `num.php` | 99 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `action_logs.php` | 97 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `dns.php` | 91 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `mail_message.php` | 90 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `resource.php` | 90 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `notification.php` | 88 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `address.php` | 72 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `money.php` | 68 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `variable_symbol.php` | 68 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
| `guid.php` | 34 | **port** | rozpad podle 5.14, ne přenos jedna ku jedné | 5.14 |
