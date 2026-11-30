# services

5 souborů, 1676 řádků. Verdikty a jejich význam popisuje [README](README.md).

| soubor | řádků | verdikt | proč | zdroj |
| --- | ---: | --- | --- | --- |
| `AclService.php` | 181 | **zahodit** | nahrazuje spatie + Policies | 8.2, 5.5 |
| `SetupService.php` | 589 | **zaniká** | nahrazuje freenetis:install | 8.4, 5.9 |
| `DatabaseInitService.php` | 498 | **zaniká** | nahrazují migrace a freenetis:install | 8.4, 5.9 |
| `DatabaseService.php` | 144 | **zaniká** | nahrazují migrace | 8.4 |
| `ExpirationCalcService.php` | 264 | **port** | výpočet expirace členství, charakterizační testy | 7 |
