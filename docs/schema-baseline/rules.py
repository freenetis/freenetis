# -*- coding: utf-8 -*-
"""Rozhodnutí o cílovém schématu (F1.2, F1.3).

Zdroj pravdy pro `build.py`. Každý řádek nese **zdroj** — kapitolu plánu nebo
měření, ze kterého rozhodnutí plyne. Co zdroj nemá, je domněnka a patří do
`OPEN`, ne do pravidla.

Pojmy: `kapitola 5.8` je přechod na PostgreSQL, `kapitola 8` rozsah,
`preflight 2026-10-03` report nad kopií produkce, `snímek` je
`legacy-schema.json` z běžící alpha29.
"""

PORT = "port"
DROP = "zahodit"
CONVERT = "převést a zahodit"
FRAMEWORK = "nahrazuje framework"
OPEN = "?"

PLAN = "kapitola 8"
DECIDED = "rozhodnuto 2026-10-20"
PG = "kapitola 5.8"
PREFLIGHT = "preflight 2026-10-03"
SNAPSHOT = "snímek alpha29"
LOCK = "1.2.0~alpha35"
LOCK_SOURCE = "rozhodnuto 2026-12-22"
LOCK_NOTE = (
    "Převod přijímá `%s` a vydanou `1.2.0`, která všechny alphy slila do "
    "jednoho upgradu a sama se prohlašuje za rovnou `alpha35`. Mezi tím "
    "a snímkem stojí šest verzí staré řady a ani jedna se baseline nedotkla: "
    "`alpha30` rozšířila `login_logs.IP_address` z `varchar(15)` na "
    "`varchar(45)` — uříznuté adresy v datech tím ale nezmizely, pozná je "
    "`AddressCheck` z hodnoty — `alpha31` změnila jen data ve `messages`, "
    "`alpha32` rozšířila `email_queues.body` na `MEDIUMTEXT`, kde cíl stropem "
    "netrpí, `alpha33` přesměrovala `requests.comments_thread_id` na "
    "`comments_threads`, kam cíl už míří, `alpha34` escapovala texty "
    "v `comments` a `messages_ip_addresses` a `alpha35` smazala "
    "`api_account_devices`, která se nepřevádí. Escapovaný text vrací "
    "převod na prostý (`EscapedTextCheck`): `comments.text` "
    "a `messages_ip_addresses.comment` nesou v cíli prostý text, takže kdo "
    "ho vkládá do HTML, escapuje ho při výpisu. Číslo platí pro hlavní řadu "
    "staré verze: větve `enterprise` a `slavicin` mají vlastní, jiné "
    "`alpha33` až `alpha35`. Stará řada žije dál, takže zámek se bude "
    "posouvat: každý `db_upgrades` nad ním se nejdřív přečte a rozhodne, co "
    "se schématem dělá, a teprve pak se zvedne (%s)." % (LOCK, LOCK_SOURCE)
)

# --- tabulky ---------------------------------------------------------------

TABLES = {}


def _tables(names, verdict, reason, source):
    for name in names:
        TABLES[name] = (verdict, reason, source)


_tables([
    "phone_calls", "phone_connections", "phone_fixed_calls",
    "phone_invoice_users", "phone_invoices", "phone_operator_prefixes",
    "phone_operators", "phone_pays", "phone_roaming_sms_messages",
    "phone_sms_messages", "phone_vpn_calls",
], DROP, "modul phone_invoices se ruší; žádný sloupec jiné tabulky na ně "
         "nevede a transfery z nich zůstávají jako účetní historie", PLAN + " (8.2)")

_tables(["invoice_templates"], DROP,
        "šablony faktur se ruší, faktury na ně nemají vazbu", PLAN + " (8.2)")

_tables(["members_traffics_daily", "members_traffics_monthly",
         "members_traffics_yearly"], DROP,
        "modul ulogd/traffic se ruší; data se nepřenášejí, nabídne se export. "
        "S nimi mizí ruční partitioning dvou tabulek", PLAN + " (8.2)")

_tables(["ulog2_ct"], DROP, "tabulka ulogd, prázdná a na MyISAM", PLAN + " (8.2)")

_tables(["api_account_devices"], DROP,
        "modul mobile_app se ruší spolu se starou mobilní aplikací", PLAN + " (8.2)")

_tables(["acl", "aco", "aco_map", "aro_groups", "aro_groups_map",
         "axo", "axo_map", "axo_sections", "groups_aro_map"], CONVERT,
        "oprávnění přecházejí na spatie/laravel-permission a Policies; staré "
        "tabulky se po převodu ruší", "kapitola 5.5, F2b.4")

_tables(["files_permissions", "file_categories_permissions"], CONVERT,
        "práva k souborům přecházejí na globální oprávnění `files.view/edit/delete` "
        "a odvození od záznamu, ke kterému soubor patří; obě tabulky visí na "
        "`aro_group_id`, které po převodu nikam nevede", "N5, F2b.4")

_tables(["filter_queries"], CONVERT,
        "uložené dotazy nahrazuje grid_views; data se jednorázově převedou",
        "kapitola 5.2.4, " + PLAN + " (8.1)")

_tables(["logs"], CONVERT,
        "záznam akcí přechází do auditního záznamu `activity_log` "
        "(spatie/laravel-activitylog); převod nese tabulku, záznam, akci, nové "
        "hodnoty bez tajných polí a autora, tabulka `logs` se ruší",
        "rozhodnuto 2026-12-21 (F4.17)")

_tables(["config"], CONVERT,
        "203 klíčů přechází do typované settings tabulky; klíče zrušených "
        "modulů se nepřevádějí a sms_* se zahazují", "kapitola 5.8, kapitola 12")

_tables(["sessions"], FRAMEWORK,
        "sessions si vede Laravel vlastní tabulkou", "kapitola 5.4")

_tables(["ip_addresses_traffics"], DROP,
        "má model i controller `traffic.php`, je to tedy modul ulogd/traffic, "
        "který se ruší spolu s `members_traffics_*`", PLAN + " (8.2)")

_tables(["bth", "users_old", "iptv"], DROP,
        "`db_upgrades` je nezakládá a v aplikaci na ně nesahá žádný kód — "
        "jsou to lokální tabulky téhle instalace, ne oficiální schéma. "
        "`bth` čte jen pohled `bth_lidi`, který zaniká s ostatními pohledy (D1)",
        DECIDED)

_tables(["cash"], DROP,
        "`db_upgrades` ji zakládá od `1.0.0~rc1`, ale nemá model a žádný dotaz "
        "na ni nesahá — jediný výskyt v kódu je překlad „Pokladna“, takže do ní "
        "tímhle kódem nikdy nezapsala žádná instance", DECIDED)

_tables(["private_users_contacts"], PORT,
        "`db_upgrades` ji zakládá od `1.0.0~rc1`, takže ji mají i jiné "
        "instalace, a portovaný `contacts.php` ji čte. Zahazuje se jen její "
        "editor `private_phone_contacts.php` (8.2)", DECIDED)

TABLE_DEFAULT = (PORT, "doména, která se portuje bez výhrad", PLAN + " (8.1)")

# --- sloupce: rozhodnutý typ ----------------------------------------------

COLUMNS = {}


def _columns(items, pg_type, reason, source):
    for table, column in items:
        COLUMNS[(table, column)] = (pg_type, reason, source)


_columns([("address_points", "gps")], "geometry(Point, 4326)",
         "bod adresy; PostGIS nahrazuje prostorové typy MySQL a převod "
         "Křovák ↔ WGS84 (ST_Transform) ruší proj4php",
         PG + ", kapitola 9.1 K10/K12")
_columns([("links", "gps")], "geometry(LineString, 4326)",
         "trasa spoje", PG + ", kapitola 9.1 K10")
_columns([("streets", "gps"), ("towns", "gps")], "geometry(Polygon, 4326)",
         "hranice ulice a obce", PG + ", kapitola 9.1 K10")

_columns([
    ("ip_addresses", "ip_address"),
    ("ip_addresses_traffics", "ip_address"),
    ("login_logs", "IP_address"),
    ("connection_requests", "ip_address"),
    ("dhcp_leases", "ip_address"),
], "inet",
    "adresa jako `inet` je indexovatelná, nejde do ní uložit nesmysl a dotaz "
    "„která adresa patří do subnetu“ je operátor `<<=`", PG)

_columns([
    ("ifaces", "mac"),
    ("connection_requests", "mac_address"),
    ("dhcp_leases", "mac_address"),
], "macaddr", "normalizace tvaru a validace zadarmo v databázi", PG)

_columns([
    ("users", "settings"),
    ("device_templates", "values"),
    ("bank_accounts", "settings"),
    ("filter_queries", "values"),
], "jsonb",
    "dotazovatelné a indexovatelné; preflight ověřil, že sloupce nemají vadu", PG + ", " + PREFLIGHT)

_columns([("subnets", "network_address"),
          ("local_subnets", "network_address")], "cidr",
         "`cidr` nese síť i prefix v jednom sloupci, takže dotaz „která adresa "
         "patří do subnetu“ je operátor `>>=`; prefix převod spočítá z masky "
         "deterministicky a masku si UI dopočítá přes `masklen()`",
         PG + ", " + DECIDED)

# Sloupce, které v baseline nevznikají, i když jejich tabulka ano.
DROPPED_COLUMNS = {
    ("subnets", "netmask"): "obsah přechází do `network_address` jako prefix "
                            "`cidr`; dva zdroje pravdy o téže masce nevznikají",
    ("local_subnets", "netmask"): "obsah přechází do `network_address` jako "
                                  "prefix `cidr`, stejně jako u `subnets`",
}
DROPPED_COLUMNS_SOURCE = PG + ", " + DECIDED

_columns([("invoices", "var_sym"), ("invoices", "con_sym")], "text",
         "variabilní i konstantní symbol může mít úvodní nuly, stejně jako "
         "`variable_symbols.variable_symbol`", DECIDED + ", " + PREFLIGHT + " (N11)")

_columns([("invoices", "invoice_nr"), ("invoices", "order_nr")], "bigint",
         "číslo faktury a objednávky se řadí číselně a generuje posloupností; "
         "`double` u nich nad 2^53 ztrácí přesnost", DECIDED)

_columns([("invoice_items", "quantity"), ("job_report_materials", "quantity"),
          ("jobs", "hours")], "numeric(12, 3)",
         "nejsou to peníze, ale `double` jim nesvědčí — tři desetinná místa "
         "unesou metry kabelu i čtvrthodiny a částka spočítaná jako množství "
         "krát cena zůstane přesná", DECIDED)

_columns([("fees", "special_type_id")], "smallint",
         "nese výčet ze `Fee_Model`, ne identifikátor řádku", DECIDED)

_columns([("files", "hash")], "bytea",
         "binary(20) je SHA-1 obsahu; nové úložiště pojmenovává soubory podle "
         "SHA-256, sloupec ale zůstává jako otisk staré instalace",
         "kapitola 5.15")

_columns([("variable_symbols", "variable_symbol")], "text",
         "15 symbolů má úvodní nulu a tři nejsou číselné, takže číselný typ "
         "data ztrácí", PREFLIGHT + " (N11)")

_columns([("users", "password")], "varchar(255)",
         "dnes `varchar(50)` a nejdelší uložený hash má 40 znaků; bcrypt má "
         "60 a argon2id přes 90, takže by se do sloupce nevešly a přihlášení "
         "by se tiše rozbilo při prvním přenastavení hesla",
         "kapitola 5.4, " + SNAPSHOT)

_columns([("user_favourite_pages", "page")], "text",
         "adresa oblíbené stránky nese i query: grid s jedním filtrem se přes "
         "255 znaků dostane běžně (DHCP výpůjčky mají 311), MySQL ji s "
         "prázdným `sql_mode` uloží useknutou uprostřed query a Postgres nemá "
         "důvod ji omezovat vůbec",
         "kapitola 5.17, issue freenetis/freenetis-frontend#13")

_columns([("streets", "street")], "varchar(50)",
         "obec bez ulic dává ulici své jméno a RÚIAN zná i delší než 30 znaků, "
         "například Nová Ves u Nového Města na Moravě", "F4.4")
_columns([("user_favourite_pages", "title")], "varchar(255)",
         "dnes `varchar(50)`, do kterých stará verze krátí `substr()`, tedy po "
         "bajtech — řez uprostřed české litery udělá neplatné UTF-8 a odpověď "
         "nejde zakódovat (ověřeno na 49 znacích a `č`)",
         "kapitola 5.17, issue freenetis/freenetis-frontend#13")

MONEY = [
    ("accounts", "balance"), ("transfers", "amount"),
    ("bank_statements", "opening_balance"), ("bank_statements", "closing_balance"),
    ("devices", "price"), ("devices", "payment_rate"),
    ("fees", "fee"),
    ("invoice_items", "author_fee"), ("invoice_items", "contractual_increase"),
    ("invoice_items", "price"), ("invoice_items", "vat"),
    ("job_reports", "price_per_hour"), ("job_reports", "price_per_km"),
    ("job_report_materials", "unit_price"),
    ("materials", "default_unit_price"),
    ("members", "entrance_fee"), ("members", "debt_payment_rate"),
    ("members", "entrance_fee_left"),
    ("requests", "suggest_amount"),
]
_columns(MONEY, "numeric(14, 2)",
         "peníze v `double` se nesčítají přesně; preflight našel 45 řádků, "
         "které se při převodu zaokrouhlí na haléře, a shoda financí na haléř "
         "je podmínka platnosti převodu", PG + ", " + PREFLIGHT + " (N2)")

CITEXT = [
    ("users", "login"),
    ("api_accounts", "username"),
    ("contacts", "value"),
    ("keys", "name"),
]
_columns(CITEXT, "citext",
         "porovnání se pod `utf8_czech_ci` nedívalo na velikost písmen a nová "
         "verze to má dělat taky; preflight ověřil, že sloučení nezpůsobí "
         "kolizi (`users.login` 5151 hodnot, `contacts.value` 5351, "
         "`keys.name` 146, `api_accounts.username` 18 — nikde žádnou)",
         PG + " (F1.3), " + PREFLIGHT + " (O4), " + DECIDED)

# --- sloupce: řazení (F1.3) ------------------------------------------------

ICU_COLLATION = "cs-CZ-x-icu"

SORTED_AS_NAMES = [
    ("users", "name"), ("users", "middle_name"), ("users", "surname"),
    ("members", "name"),
    ("towns", "town"), ("towns", "quarter"), ("streets", "street"),
    ("address_points", "name"),
    ("devices", "name"), ("clouds", "name"), ("keys", "name"),
    ("materials", "name"), ("countries", "country_name"),
]

SORTING_SOURCE = PG + " (F1.3)"
SORTING_REASON = (
    "MySQL řadilo `utf8_czech_ci`, PostgreSQL by bez kolace řadil podle bajtů "
    "a `Čapek` by skončil za `Žák`. Měřeno 2026-10-02: `č`, `ř`, `š`, `ž` jsou "
    "samostatná písmena, `a` = `á`"
)

# --- sloupce: mechanický převod -------------------------------------------
#
# Pořadí rozhoduje; první pravidlo, které sedí, vyhrává. `probe` jsou data ze
# snímku, ne deklarace.


def is_boolean(column):
    probe = column.get("probe") or {}
    low, high = probe.get("min"), probe.get("max")
    if low is None or high is None:
        return None
    return float(low) >= 0 and float(high) <= 1


ENUMS_SOURCE = "rozhodnuto 2026-11-14 (F3.2)"

# Sloupec, který v datech snímku drží jen 0 a 1, ale v kódu má další hodnotu.
# Pravidlo výše měří data, takže by z něj udělalo `boolean` — a převod by se
# na instalaci, která tu hodnotu používá, zastavil.
NOT_A_BOOLEAN = {
    ("invoices", "invoice_type"): "vydaná (0), nebo přijatá (1) faktura "
                                  "(`Invoice_Model`); není to pravda/nepravda "
                                  "a stejné rozhodnutí padlo i ve formuláři "
                                  "staré verze",
    ("job_reports", "payment_type"): "kredit (0), hotovost (1), jinak (2) "
                                     "(`Job_report_Model::PAYMENT_OTHER`); "
                                     "ve snímku je jen 0 a 1",
    ("messages", "self_cancel"): "vypnuto (0), člen (1), adresa (2) "
                                 "(`Message_Model::SELF_CANCEL_IP`); "
                                 "ve snímku je jen 0 a 1",
    ("sms_messages", "type"): "přijatá (0), nebo odeslaná (1) zpráva "
                              "(`Sms_message_Model`); směr, ne příznak",
}

DEFAULTS = [
    ("tinyint", "boolean", "drží jen 0 a 1",
     PG + ", " + PREFLIGHT + " (69 ze 102 sloupců)"),
    ("tinyint-state", "smallint", "nese stav, ne pravdivostní hodnotu",
     PREFLIGHT + " (26 ze 102 sloupců)"),
    ("tinyint-empty", "smallint", "tabulka je prázdná, rozsah hodnot se nedá změřit",
     SNAPSHOT),
    ("smallint", "smallint", "", SNAPSHOT),
    ("mediumint", "integer", "", SNAPSHOT),
    ("int", "integer", "", SNAPSHOT),
    ("bigint", "bigint", "", SNAPSHOT),
    ("datetime", "timestamptz", "aplikace dnes počítá s Europe/Prague natvrdo; "
     "letní čas přestane být zdrojem chyb", PG),
    ("timestamp", "timestamptz", "", PG),
    ("date", "date", "", SNAPSHOT),
    ("time", "interval", "sloupec drží délku hovoru, ne denní čas", SNAPSHOT),
    ("char", "char", "", SNAPSHOT),
    ("varchar", "varchar", "", SNAPSHOT),
    ("text", "text", "", SNAPSHOT),
    ("tinytext", "text", "", SNAPSHOT),
    ("mediumtext", "text", "", SNAPSHOT),
    ("longtext", "text", "", SNAPSHOT),
    ("binary", "bytea", "", SNAPSHOT),
    ("varbinary", "bytea", "", SNAPSHOT),
    ("blob", "bytea", "", SNAPSHOT),
]

IDENTIFIER = ("bigint",
              "identifikátory jdou na `bigint`, aby se u rostoucích tabulek "
              "(`api_account_logs` 6,67 mil., `transfers` 573 tis.) neřešil "
              "strop `int`", PG)

# --- co plán neříká a je to volba -----------------------------------------

OPEN_COLUMNS = []

OPEN_STRUCTURE = []

# --- vazby, klíče a údržba -------------------------------------------------

# Polymorfní vazbu cizí klíč nést nemůže; v Eloquentu je to `morphTo()`.
POLYMORPHIC = {
    ("watchers", "aro_id"): ("`aro_type` + `aro_id`, kdo sleduje",
                             "kapitola 11 (D4)"),
    ("watchers", "fk_id"): ("`type` + `fk_id`, co sleduje", "kapitola 11 (D4)"),
    ("votes", "fk_id"): ("`type` + `fk_id`; `Vote_Model` má `WORK = 1` "
                         "(`jobs`), `WORK_REPORT = 2` (`job_reports`) a "
                         "`REQUEST = 3` (`requests`), v datech jsou typy 1 "
                         "(12 059 řádků) a 3 (69). D4 ji nejmenuje, je to ale "
                         "tentýž tvar jako `watchers`", DECIDED),
}

# Sloupce, které končí na `_id`, ale na nic neodkazují.
NOT_A_REFERENCE = {
    ("subnets", "OSPF_area_id"): "číslo OSPF oblasti, ne odkaz na řádek",
    ("email_queues", "message_id"): "hlavička `Message-ID` odeslaného "
                                    "e-mailu, ne odkaz na `messages` — "
                                    "sloupec je `text`",
    ("fees", "special_type_id"): "výčet v kódu, ne odkaz: `Fee_Model` má "
                                 "`MEMBERSHIP_INTERRUPT = 1`, "
                                 "`FEE_FREE_REGULAR_MEMBER = 2`, "
                                 "`NON_MEMBER = 3` a `HONORARY_MEMBER = 4`; "
                                 "v datech je po jednom řádku od každého "
                                 "a 28× NULL",
}

# Cizí klíč staré verze míří na jinou tabulku, než jakou nese jméno sloupce.
# Baseline ho přesměruje tam, kam sloupec podle aplikace patří.
RETARGETED = {
    ("requests", "comments_thread_id"): (
        "comments_threads",
        "stará verze do `alpha32` míří na `comments` "
        "(`db_upgrades/upgrade_1.1.0.php:430`), ale sloupec nese vlákno "
        "a aplikace ho tak používá (`controllers/requests.php:909` čte "
        "komentáře vlákna, `:921` odkazuje na `comments/add/<id>`); "
        "na kopii produkce má hodnotu 14 z 59 žádostí a všech 14 existuje "
        "i v `comments_threads`. Ponechaný klíč by při `ON DELETE SET NULL` "
        "odpojil vlákno žádosti ve chvíli, kdy zmizí komentář s týmž číslem",
    ),
}

# Tabulky, které dnes primární klíč nemají. Měřeno na snímku: žádná z uvedených
# kombinací nemá duplikát, takže PK jde postavit z existujících sloupců a nic
# se nepřidává.
PRIMARY_KEYS = {
    "address_points_files": (["address_point_id", "file_id"],
                             "1212 řádků, 1212 kombinací"),
    "tickets_files": (["ticket_id", "file_id"], "412 řádků, 412 kombinací"),
    "tickets_users": (["ticket_id", "user_id"], "15 023 řádků, 15 023 kombinací"),
    "dns_zones_map": (["dns_zone_id", "ip_address_id"], "prázdná"),
    "device_active_links_map": (["device_active_link_id", "device_id", "type"],
                                "16 043 řádků, 16 043 kombinací"),
}
PRIMARY_KEYS_SOURCE = PG + ", " + DECIDED + ", " + SNAPSHOT

# Unikátní indexy, které ve staré verzi nejsou.
UNIQUE_INDEXES = {
    ("ip_addresses", "ip_address"):
        ("adresa má být jedinečná; deset řádků ji dnes sdílí s jiným, což "
         "`legacy:preflight` vypíše a nabídne možnosti se zápisem do "
         "`resolutions`", DECIDED + ", " + PREFLIGHT),
}

# Obyčejné indexy, které nová verze přidává; stará je nemá.
ADDED_INDEXES = {}

# Obyčejné indexy staré verze, které v baseline nevznikají.
DROPPED_INDEXES = {}

# Unikátní indexy staré verze, které nová ruší — a nechávají obyčejný.
DROPPED_UNIQUE_INDEXES = {
    ("files", "path"):
        ("`path` je klíč obsahu v novém úložišti (SHA-256), ne cesta s "
         "uživatelským jménem; tentýž obsah nahraný víckrát (40 hašů se "
         "opakuje) sdílí jeden klíč. Index zůstává kvůli otázce, jestli obsah "
         "ještě někdo čte", "kapitola 5.15, F2b.3"),
}

# Sloupce, které nově NULL připouštějí, i když stará data žádný nemají.
NULLABLE = {
    ("login_logs", "IP_address"):
        ("adresu, kterou nikdo nezná, nese NULL — 1 587 záznamů má IPv6 "
         "uříznutou starým `varchar(15)` a celá se z ní sestavit nedá; "
         "přihlášení se kvůli své adrese nemaže. Jedna uříznutá hodnota "
         "(`2a09:bac0:114::`, 1 řádek) se trefila do `::`, takže jako "
         "adresa platná je a převede se — ukazuje ale na kratší prefix, "
         "než odkud se někdo přihlásil",
         "kapitola 5.8, " + LOCK_SOURCE),
    ("files", "path"):
        ("prázdný klíč znamená, že obsah k dispozici není — při převodu na "
         "disku chyběl; záznam o souboru se kvůli tomu nemaže",
         "kapitola 5.15, F2b.3"),
    ("users", "member_id"):
        ("správce instalace nemusí patřit žádnému subjektu: uživatelé jsou "
         "společní všem tenantům, subjekt patří jednomu (domovský tenant)",
         "F4.18"),
}

# Kde se mění způsob údržby, ne tvar.
RETENTION = {}

# --- měkké mazání ---------------------------------------------------------
#
# Stará verze maže natvrdo a cestu zpátky nemá: `logs` sice smazání zaznamená
# (`action = 2`), ale obsah řádku v `values` neukládá a log drží 31 dní.
# `deleted_at` dostávají rodiče, jejichž smazání kaskáduje dál.

SOFT_DELETES = {
    "members": "smazání kaskáduje do 14 tabulek včetně `users` a `invoices`",
    "users": "smazání kaskáduje do 20 tabulek včetně `jobs`, `job_reports`, "
             "`sms_messages` a `mail_messages`, tedy do historie práce",
    "devices": "27 smazání za 42 dní; kaskáduje do `ifaces`, `device_admins`, "
               "`device_engineers`, `dhcp_leases` a `monitor_hosts`",
    "ifaces": "53 smazání za 42 dní; kaskáduje do `ifaces_vlans`, "
              "`ifaces_relationships` a `ip_addresses`",
    "subnets": "60 smazání za 42 dní; kaskáduje do pěti tabulek",
    "tickets": "kaskáduje do `tickets_comments`, `tickets_changes`, "
               "`tickets_files` a `tickets_users`",
    "files": "řádek nese cestu k souboru na disku, takže smazání bez stopy "
             "znamená osiřelý soubor, nebo ztracený obsah",
    "address_points": "kaskáduje do vazeb na kontakty a soubory",
    "vlans": "kaskáduje do `ifaces_vlans`; archivace je nechá, takže obnova "
             "vrátí VLAN na porty. Tag uvolní částečný index (F4.14)",
}
SOFT_DELETES_SOURCE = DECIDED
# Tabulky, o jejichž archivaci se rozhodlo později.
SOFT_DELETES_SOURCES = {"vlans": "rozhodnuto 2026-12-20"}

# Archiv, který říká i kdo záznam archivoval (`deleted_by`, při smazání
# uživatele NULL) a proč (`deleted_note`). Od F4.17 (rozhodnuto 2026-12-21)
# to nese auditní záznam (`activity_log`, událost `archived`), takže žádná
# tabulka tyto sloupce nemá.
ARCHIVED_BY = {}

# Proč ne u ostatních — ať se to nerozhoduje znovu.
NO_SOFT_DELETES = {
    "ip_addresses": "adresa má unikátní index a smazání ji má **uvolnit**; "
                    "měkce smazaná by zůstala obsazená",
    "transfers": "u peněz je měkce smazaný záznam past — převod ověřuje shodu "
                 "zůstatků na haléř a `deleted_at` dělá otázku, jestli se "
                 "řádek počítá. Mazání se zakazuje v Policy, ne sloupcem",
    "accounts": "totéž co u `transfers`",
    "bank_transfers": "totéž co u `transfers`",
    "invoices": "totéž co u `transfers`",
}

# Unikátní index zůstává plný i na měkce mazaných tabulkách: login ani cesta
# k souboru se nemají recyklovat a číslo člena je historický údaj.
SOFT_DELETE_UNIQUE_STAYS_FULL = True

# --- tenanti ----------------------------------------------------------------
#
# Tenant je hranice dat (zápis R1, R10). Každá tabulka, která se portuje,
# nese `tenant_id`, kromě společných číselníků (R6) a globálních tabulek
# uživatelů. Sloupec má výchozí hodnotu z proměnné spojení
# `freenetis.tenant`, takže řádek bez tenanta v kontextu nevznikne (F4.18).

TENANTS_SOURCE = "rozhodnuto 2026-12-21 (F4.18)"

SHARED_TABLES = {
    "countries": "státy jsou všem stejné",
    "towns": "obce z RÚIAN (R6)",
    "streets": "ulice z RÚIAN (R6)",
    "address_points": "adresní body z RÚIAN (R6)",
    "device_templates": "šablony zařízení (R6)",
    "translations": "překlady (R6)",
    "enum_types": "typy členů, zařízení, kontaktů a tiketů zůstávají společné "
                  "(F4.18, otázka 9)",
    "enum_type_names": "názvy společných typů",
    "account_attributes": "účtová osnova s pevnými čísly účtů",
}

GLOBAL_TABLES = {
    "users": "uživatel je globální identita (R4)",
    "login_logs": "přihlášení patří uživateli, ne tenantu",
    "user_favourite_pages": "oblíbené stránky uživatele; tenant stránky nese "
                            "vlastní sloupec (F4.18)",
}

# Globální tabulky, jejichž řádek tenanta jmenovat může, ale nemusí.
OPTIONAL_TENANT = {
    "user_favourite_pages": "tenant, pod jehož adresou stránka leží; bez "
                            "tenanta je to stránka pohledu „Vše“. Cesta se "
                            "ukládá bez tenanta, změna slugu ji nerozbije",
}

# Jedinečnost, která zůstává přes celou instalaci: přihlašovací jména.
GLOBAL_UNIQUE_INDEXES = {
    ("api_accounts", "username"): "strojový účet se přihlašuje jménem bez tenanta",
    ("users", "login"): "uživatel se přihlašuje loginem bez tenanta",
}

# --- provozovatelé -----------------------------------------------------------
#
# Provozovatel (`operators`) vede účty; členství a zákaznický vztah nese
# `affiliations`. Obě tabulky a `operator_default_fees` stará verze nemá,
# takže tu nejsou: odkud se berou, říká převodník (`SplitMembers`).

OPERATORS_SOURCE = "rozhodnuto 2026-12-22 (F4.19)"

# Tabulka => proč `operator_id` smí být prázdný; bez důvodu je povinný.
OPERATOR_OWNED = {
    "accounts": "",
    "fees": "",
    "invoices": "",
    "members_fees": "",
    "membership_transfers": "",
    "transfers": "",
    "variable_symbols": "",
    "bank_accounts": "prázdný u protiúčtů, které provozovateli nepatří",
    "sequences": "prázdný u řady klíčů, která patří celé organizaci",
}

# Sloupce členství, které z `members` odešly do `affiliations`.
MOVED_TO_AFFILIATION = [
    "type", "registration", "entrance_date", "leaving_date", "entrance_fee",
    "entrance_fee_left", "entrance_fee_date", "debt_payment_rate",
    "entrance_form_received", "entrance_form_accepted",
    "applicant_registration_datetime", "applicant_connected_from",
    "sequence_id", "sequence_number",
]

# Sloupec staré verze => sloupec vztahu, který ho nahrazuje; None je nový
# vedle původního.
AFFILIATED = [
    ("accounts", None, "affiliation_id", "SET NULL",
     "kreditní účet patří vztahu; ostatní účty žádný nemají"),
    ("members_fees", "member_id", "affiliation_id", "CASCADE", ""),
    ("membership_interrupts", "member_id", "affiliation_id", "CASCADE", ""),
    ("membership_transfers", "from_member_id", "from_affiliation_id", "CASCADE", ""),
    ("membership_transfers", "to_member_id", "to_affiliation_id", "CASCADE", ""),
]

# Jedinečnost, která místo v organizaci platí u provozovatele.
OPERATOR_UNIQUE_INDEXES = {
    ("variable_symbols", "variable_symbol"): "dva provozovatelé smějí mít týž symbol",
}

# Cíle složených klíčů, které nedovolí odkaz na záznam jiného provozovatele.
SAME_OPERATOR_KEYS = ["accounts", "fees", "sequences"]


# --- nálezy, které nejsou rozhodnutí o schématu ---------------------------

NOTES = [
    ("Textový sloupec nese prostý text, HTML jen vyjmenované",
     "Formuláře staré verze ukládaly text escapovaný pro HTML a většina ho "
     "při každé úpravě escapovala znovu; převod ho vrací na prostý, takže kdo "
     "ho vkládá do HTML, escapuje ho při výpisu. HTML zůstává "
     "v `devices.comment`, `email_queues.body`, `mail_messages.body`, "
     "`messages.text`, `messages.email_text`, `tickets.comment`, "
     "`tickets_comments.comment` a v `tickets_changes_details` u změn "
     "`comment` a `added_comment`. Verdikt každého sloupce drží "
     "`App\\Legacy\\Schema\\EscapedText`; nový textový sloupec staré verze "
     "shodí `EscapedTextTest`, dokud ho nedostane."),
    ("Osiřelé vazby a duplicitní adresy neřeší baseline, ale převod",
     "Preflight našel 5765 řádků, které po zavedení cizích klíčů neprojdou — "
     "5709 z nich je `device_active_links_map.device_id`. Baseline klíč "
     "deklaruje; na datech se zastaví `legacy:preflight`, vypíše je a nabídne "
     "možnosti, a rozhodnutí se zapíše do `resolutions`, takže zkušební i "
     "ostrý běh dopadnou stejně. Stejně se řeší deset duplicitních IP. Platí "
     "to pro každou instalaci, ne jen pro tuhle."),
    ("`device_active_links_map.device_id` není jeden cíl, rozhoduje `type`",
     "Stará verze tam cizí klíč nemá a podle `type` mění join: 1 je "
     "`devices`, 2 je `device_templates` "
     "(`models/device_active_link.php:203`, tytéž konstanty při každém "
     "zápisu). Baseline klíč na `devices` doplnila, takže z 5715 řádků, "
     "které po jeho zavedení neprojdou, je 5423 opravdu osiřelých (zařízení "
     "už není), ale **292 jsou platné odkazy na šablony** — ty by se "
     "smazaly jako odpad. Vrstva vztahů proto obě strany filtruje na typ 1 "
     "(F3.1), šablonová strana vztah nemá. Jak s tím naložit ve schématu — "
     "polymorfní sloupec jako `watchers.fk_id`, dva sloupce, nebo přijmout "
     "ztrátu 296 řádků — je otevřené rozhodnutí, ne nález převodu."),
    ("`users.application_password` je v databázi v otevřené podobě",
     "Není to pozůstatek `mobile_app`. Je to heslo pro služby za RADIUSem "
     "(VPN, aktivní prvky), nastavuje se z karty člena a nápověda staré verze "
     "sama říká, že se ukládá nezašifrované — RADIUS ho jinak použít neumí. "
     "`varchar(50)` mu proto stačí, hash to není. Jestli s tím jde něco "
     "udělat, je samostatná otázka mimo přepis schématu."),
    ("`email_queues.body` naráží na strop MySQL `TEXT`",
     "Ve 2,65 mil. řádků je nejdelší hodnota přesně 65 535 znaků, takže část "
     "odeslaných e-mailů je dnes uříznutá. V Postgresu `text` strop nemá a "
     "nové zprávy se zkracovat přestanou; uříznutý obsah se ale nevrátí."),
]
