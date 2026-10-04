# FreenetIS

FreenetIS is an open source information system for managing community-based networks.
It provides features like payment management, user and device management, services management etc.

* [Home page](http://www.freenetis.org)
* [Documentation (CZE)](http://wiki.freenetis.org)
* [Installation instruction (CZE)](http://wiki.freenetis.org/index.php/Instalace)
* [Developer page](https://dev.freenetis.org/projects/freenetis)
* [DEB repository](http://repository.freenetis.org)

## Lokální vývojové prostředí

Celý stack — MariaDB, legacy Kohana backend a nový Next.js frontend — nastartuje
jeden příkaz:

```bash
./dev.sh
```

Pak odpovídá:

| | |
| --- | --- |
| <http://localhost:3000> | nový frontend (`next dev`) |
| <http://localhost:1515> | legacy backend (Apache + PHP 8.1) |
| `localhost:3306` | MariaDB (`freenetis` / `freenetis`, root `root`) |

Skript nic nepřepisuje — co chybí, doplní, a jinak nechá věci být. Na čisté
klonu založí `config.php` z `config-sample.php`, `docker-compose.yml`
z `docker-compose-example.yml` a `frontend/.env.local`
z `frontend/.env.example` (do něj je ještě potřeba doplnit
`NEXT_PUBLIC_MAPYCZ_API_KEY`, jinak nepojedou mapy). První tři jmenované soubory
jsou v `.gitignore`, proto je čerstvý klon nemá a je nutné je odvodit ze vzorů,
které verzované jsou. Databázi plní seeder `docker/init.sql`, který si
`docker-compose-example.yml` připojuje jako `docker-entrypoint-initdb.d`.

Backend se startuje přes `docker compose up -d --wait`, takže frontend naběhne
teprve ve chvíli, kdy backend skutečně odpovídá — ne jen kdy existuje jeho
container. `app` k tomu má healthcheck s `start_period` 90 s, protože entrypoint
před předáním řízení Apachi ještě pouští `composer install`.

Zastavení: `Ctrl-C` ukončí frontend, `docker compose down` zbytek.

### Proč frontend neběží v containeru

`docker-compose.yml` záměrně nemá službu `frontend`. Frontend má jednu jedinou
adresu backendu (`NEXT_PUBLIC_BACKEND_*`, viz
[`frontend/config.tsx`](frontend/config.tsx)) a ta musí být současně správná pro
dva různé volající:

* **prohlížeč** — ten se na backend dostane na publikovaném `localhost:1515`;
* **samotný Next.js server** — přes tutéž adresu fetchuje v každé route
  `app/api/freenetis/*` a v server actions přihlášení.

V containeru je `localhost:1515` jeho vlastní loopback, takže by každý
server-side fetch selhal — a protože přes ně jdou všechna data, nefungovalo by
nic. Adresa, která vyjde oběma stranám, proto vyžaduje nejdřív **oddělenou
server-side adresu backendu v kódu frontendu**; dokud ta není, je služba
`frontend` v compose nutně rozbitá.

Mimo to by containerizace `next dev` na macOS stála víc, než by přinesla:
Turbopack HMR přes bind mount je výrazně pomalejší a `node_modules` i `.next` by
musely být container-only volumes, protože nativní závislosti (`sharp`,
`lightningcss`, `@next/swc`) jsou vázané na platformu — hostitelské
`node_modules` postavené na macOS v linuxovém containeru nefungují.

### Docker

`docker compose build` stojí na `php:8.1.16-apache`, tedy na Debianu 11
(bullseye). Ten je po EOL a `deb.debian.org` už jeho `.deb` soubory neservíruje,
takže [`Dockerfile`](Dockerfile) přepíná apt na `snapshot.debian.org`.
Na bullseye zůstáváme kvůli rozšíření `imap`: potřebuje `libc-client-dev`
(virtuální balík uw-imapu), a uw-imap Debian od bookwormu nemá — novější base
image by tedy znamenal `imap` z aplikace vyhodit.
