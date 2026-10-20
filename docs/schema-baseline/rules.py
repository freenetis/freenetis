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
PG = "kapitola 5.8"
PREFLIGHT = "preflight 2026-10-03"
SNAPSHOT = "snímek alpha29"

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

_tables(["filter_queries"], CONVERT,
        "uložené dotazy nahrazuje grid_views; data se jednorázově převedou",
        "kapitola 5.2.4, " + PLAN + " (8.1)")

_tables(["config"], CONVERT,
        "203 klíčů přechází do typované settings tabulky; klíče zrušených "
        "modulů se nepřevádějí a sms_* se zahazují", "kapitola 5.8, kapitola 12")

_tables(["sessions"], FRAMEWORK,
        "sessions si vede Laravel vlastní tabulkou", "kapitola 5.4")

_tables([
    "bth", "users_old", "iptv", "ip_addresses_traffics",
    "private_users_contacts", "cash",
], OPEN, "", "")

TABLE_DEFAULT = (PORT, "doména, která se portuje bez výhrad", PLAN + " (8.1)")

# Co se o otevřených tabulkách ví, aby se rozhodovalo z faktů, ne z názvu.
OPEN_TABLES = {
    "bth": "29 řádků, sloupce `ulice`, `od`, `do`; čte je pohled `bth_lidi`. "
           "Kapitola 8 to nepokrývá a v modulech se to nejmenuje.",
    "users_old": "2859 řádků, struktura shodná s `users` (16 sloupců). "
                 "Vypadá jako pozůstatek staré migrace, ne jako živá tabulka.",
    "iptv": "474 řádků na MyISAM, sloupce `name`, `login`. Modul `iptv` není "
            "v 8.1 ani v 8.2.",
    "ip_addresses_traffics": "8920 řádků se stejnými sloupci jako "
                             "`members_traffics_*`, které 8.2 ruší s ulogd. "
                             "Jmenovitě uvedená ale není.",
    "private_users_contacts": "559 řádků. 8.2 ruší `private_phone_contacts`, "
                              "tabulka se ale jmenuje jinak a váže `users` na "
                              "`contacts`, ne na telefonní fakturaci.",
    "cash": "prázdná, sloupce `member_id`, `transfer_id`. Patří k financím, "
            "které se portují, ale nemá data ani zřejmé použití.",
}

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
    ("logs", "values"),
    ("users", "settings"),
    ("device_templates", "values"),
    ("bank_accounts", "settings"),
    ("filter_queries", "values"),
], "jsonb",
    "dotazovatelné a indexovatelné; preflight ověřil, že všech 130 550 řádků "
    "`logs.values` je platný JSON a ostatní sloupce nemají vadu", PG + ", " + PREFLIGHT)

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
]
_columns(CITEXT, "citext",
         "identita se pod `utf8_czech_ci` porovnávala bez ohledu na velikost "
         "písmen; preflight ověřil, že sloučení nezpůsobí kolizi "
         "(users.login 5151 hodnot, api_accounts.username 18, žádná kolize)",
         PG + " (F1.3), " + PREFLIGHT + " (O4)")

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

OPEN_COLUMNS = [
    (["subnets.network_address", "subnets.netmask",
      "local_subnets.network_address", "local_subnets.netmask"],
     "Jeden sloupec `cidr`, nebo dva `inet`?",
     "Kapitola 5.8 posílá subnety na `cidr`, jenže síť a maska jsou dnes dva "
     "sloupce a `cidr` je nese v jednom. Sloučit znamená sloupec zrušit, což "
     "je přejmenování schématu — a to se podle téže kapitoly nedělá. "
     "Druhá možnost je nechat dva sloupce `inet` a `cidr` přidat až "
     "samostatnou migrací po 2.0.0."),
    (["invoices.invoice_nr", "invoices.var_sym", "invoices.con_sym",
      "invoices.order_nr"],
     "Číslo faktury a symboly: `text`, nebo `bigint`?",
     "Jsou dnes `double`, tedy ani jedno. U `variable_symbols.variable_symbol` "
     "rozhodl preflight pro `text` kvůli úvodním nulám; tyhle čtyři sloupce "
     "mají stejný problém, ale kapitola o nich nemluví. Tabulka má jeden řádek."),
    (["invoice_items.quantity", "job_report_materials.quantity",
      "jobs.hours"],
     "Množství a hodiny: jaká přesnost `numeric`?",
     "Nejsou to peníze, takže `numeric(14, 2)` pro ně neplatí, ale `double` "
     "jim také nesvědčí — `jobs.hours` je v preflightu mezi sloupci, které se "
     "zaokrouhlují. Potřebují vlastní přesnost, třeba `numeric(12, 3)`."),
    (["contacts.value"],
     "Kontakt jako `citext`?",
     "Sloupec drží e-maily i telefony podle `type`. Preflight ověřil, že "
     "e-maily nekolidují (5351 hodnot, 5335 odlišných, shodné i binárně), "
     "ale `citext` by platil i pro telefonní čísla, kde nemá význam."),
    (["keys.name"],
     "Jméno klíče jako `citext`?",
     "Preflight ho měřil mezi identitami (146 hodnot, žádná kolize), ale "
     "jméno klíče není přihlašovací údaj; `citext` by změnil chování "
     "kontroly unikátnosti."),
]

# Polymorfní vazby cizí klíč mít nemohou (D4).
POLYMORPHIC = {
    ("logs", "object_id"): "`table_name` + `object_id`, v Eloquentu `morphTo()`",
    ("watchers", "aro_id"): "`aro_type` + `aro_id`, kdo sleduje",
    ("watchers", "fk_id"): "`type` + `fk_id`, co sleduje",
}
POLYMORPHIC_SOURCE = "kapitola 11 (D4)"

OPEN_STRUCTURE = [
    ("Primární klíč pro šest tabulek bez něj",
     "`address_points_files`, `device_active_links_map`, `dns_zones_map`, "
     "`logs`, `tickets_files`, `tickets_users` nemají PK (zbylé dvě z osmi se "
     "zahazují). Kapitola 5.8 říká, že baseline PK doplní, ale ne jaký: "
     "složený z existujících sloupců, nebo nový `id`? U `logs` (132 838 řádků, "
     "partitionovaná) to souvisí s tím, že partitioning v Postgresu vyžaduje "
     "partiční klíč v PK."),
    ("Osiřelé vazby před zavedením cizích klíčů",
     "Preflight našel 5765 řádků, které po zavedení FK neprojdou — z toho "
     "5709 je `device_active_links_map.device_id`. Převod se u nich zastaví a "
     "čeká na zápis v `resolutions`; rozhodnutí (smazat řádek, nebo vazbu "
     "vynulovat) ale v plánu není."),
    ("Unikátní index na `ip_addresses.ip_address`",
     "Deset řádků sdílí adresu s jiným. Dokud index není unikátní, převod "
     "projde; s ním se zastaví. Kapitola 5.8 to jmenuje jako podmíněný nález, "
     "nerozhoduje ho."),
    ("`votes.fk_id` — polymorfní vazba, nebo cizí klíč?",
     "Tabulka má `type` + `fk_id` stejně jako `watchers`, jenže D4 mezi "
     "polymorfními vazbami jmenuje `logs`, `watchers`, `comments_threads` a "
     "`log_queues`, nikoliv `votes` (12 128 řádků). Na odpovědi visí, jestli "
     "sloupec dostane cizí klíč, nebo `morphTo()`."),
    ("`users.application_password` — zůstává?",
     "`varchar(50)`, v datech nejdéle 24 znaků. Kapitola 8.2 ruší "
     "`mobile_app`, která bývala jeho hlavním konzumentem; jestli ho používá "
     "ještě něco jiného, plán neříká. Pokud zůstane, platí pro něj totéž co "
     "pro `password` — musí unést dnešní hash."),
    ("Partitioning `logs`",
     "Dnes ruční přes `TO_DAYS()` skládané cronem. Kapitola 5.8 chce "
     "deklarativní partitioning, neříká ale rozsah oddílu ani jak dlouho se "
     "oddíly drží."),
]
