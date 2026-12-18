# FreenetIS

FreenetIS is an open source information system for managing community-based networks.
It provides features like payment management, user and device management, services management etc.

* [Domovská stránka](https://www.freenetis.org)
* [Instalace a upgrade](https://www.freenetis.org/install/)
* [Dokumentace](https://wiki.freenetis.org)
* [Hlášení chyb a požadavků](https://gitlab.slavicin.unart.cz/freenetis/freenetis/-/issues)
* [Nové uživatelské rozhraní (freenetis-frontend)](https://gitlab.slavicin.unart.cz/freenetis/freenetis-frontend)

Vývoj probíhá na [GitLabu](https://gitlab.slavicin.unart.cz/freenetis/freenetis).
Repozitář [na GitHubu](https://github.com/freenetis/freenetis) je jen jeho
automatické zrcadlo, issues ani pull requesty se tam nesledují.

## Instalace

Od verze 1.2 se FreenetIS instaluje přes Docker. Instalátor s
`docker-compose.yml` (databáze, backend a nové uživatelské rozhraní) a postup
instalace, upgradu i přechodu ze starší instalace jsou na
[www.freenetis.org/install](https://www.freenetis.org/install/).

Obraz backendu je na Docker Hubu jako
[`freenetis/freenetis`](https://hub.docker.com/r/freenetis/freenetis):

| Tag | Obsah |
| --- | --- |
| `1.2`, `1.2.0`, … | vydané verze |
| `latest` | poslední vydaná verze |
| `develop` | vývojová verze z větve `develop` |

### Konfigurace obrazu

Konfigurace (`config.php`) se při každém startu kontejneru vygeneruje
z proměnných prostředí `FREENETIS_*`: název proměnné bez prefixu a malými
písmeny je klíč z [`config-sample.php`](config-sample.php), např.
`FREENETIS_DB_HOST` → `$config['db_host']`. Povinné jsou `FREENETIS_DB_HOST`,
`FREENETIS_DB_NAME`, `FREENETIS_DB_USER` a `FREENETIS_DB_PASSWORD` (neprázdné).
Ruční úpravy vygenerovaného `config.php` se při startu přepíší; vlastní soubor
lze místo toho připojit jako volume – pak v něm nastavte `files_basepath` na
`/var/www/files/`, jinak se nahrané soubory ukládají do `media/upload/`, která
není volume a je veřejně dostupná.

| Proměnná | Význam |
| --- | --- |
| `FREENETIS_DB_*` | připojení k databázi |
| `FREENETIS_DOMAIN`, `FREENETIS_PROTOCOL` | adresa, na které je backend dostupný |
| `FREENETIS_ALLOWED_FRONTEND_DOMAIN` | adresa nového uživatelského rozhraní (CORS) |
| `FREENETIS_FILES_BASEPATH` | nahrané soubory, výchozí `/var/www/files/` (mimo webroot) |
| `FREENETIS_PHP_*` | nastavení PHP, např. `FREENETIS_PHP_UPLOAD_MAX_FILESIZE=16M` |
| `FREENETIS_SCHEDULER` | `false` vypne plánovač spouštěný v kontejneru každou minutu |
| `FREENETIS_TRUSTED_PROXIES` | adresy nebo rozsahy (CIDR) reverzních proxy, jejichž `X-Forwarded-For` se má brát v úvahu, oddělené mezerou |

Data, která je potřeba zachovat, jsou ve volumes `/var/www/files`,
`/var/www/html/upload`, `/var/www/html/media/files/emails` a
`/var/www/html/logs`. Databáze musí běžet s prázdným `sql_mode`
(`--sql-mode=""`).

Přesměrování a upozorňování členů potřebuje skutečnou IP adresu klienta: před
kontejnerem musí být reverzní proxy, která posílá `X-Forwarded-For`, a její
adresa musí být v `FREENETIS_TRUSTED_PROXIES`. Bez toho se hlavička ignoruje,
aby se nikdo nemohl vydávat za jinou adresu.

### Verze 1.1

Verze 1.1.x se dál udržuje ve větvi `1.1.x` a instaluje se z
[DEB repozitáře](http://repository.freenetis.org).

## Vývoj

Vývojové prostředí s novým uživatelským rozhraním je v projektu
[freenetis-frontend](https://gitlab.slavicin.unart.cz/freenetis/freenetis-frontend).

Testy běží v CI (`.gitlab-ci.yml`) proti MariaDB naplněné z `tests/test.sql`:

```bash
# PHPUnit (konfigurace podle tests/config.sample.ini)
application/vendors/vendor/bin/phpunit

# Unit tester proti běžící instanci
cd application/vendors/unit_tester/
./tester.sh http://localhost admin admin123
```

Obraz se staví z [`Dockerfile`](Dockerfile) na `php:8.4-apache-bookworm`
(Debian 12). Rozšíření `imap` už od PHP 8.4 není součástí jádra, proto ho
instaluje z PECL.
