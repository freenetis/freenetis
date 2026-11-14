# -*- coding: utf-8 -*-
"""Rozhodnutí o kontraktové vrstvě (F2.6).

Tvar odpovědí je zmrazený ve frontendovém balíčku `contract/` — zod schémata
a z nich vygenerované JSON Schema. Tenhle soubor neopakuje, co už říká
schéma; drží jen to, co se z něj vyčíst nedá:

* **které callbacky smí grid pojmenovat** a kdo je vykresluje. Schéma říká
  jen `callback: string`, takže překlep v něm projde. Jmen je 168 a žádný
  jediný zdroj je nezná všechna,
* **jak se jmenují operátory filtru** v novém modelu a čemu odpovídají
  v číselníku staré verze (kapitola 5.2.4),
* **jaké operátory smí který typ sloupce** — z toho se při načtení ověřuje
  uložený pohled.
"""

DECIDED = "rozhodnuto 2026-10-21"
PLAN = "kapitola 5.2"

LEGACY_HELPER = "`application/helpers/callback.php`"
LEGACY_BACKEND = "`callback::is_backend_callback()`"
LEGACY_USAGE = "volání `->callback('…')` ve staré verzi"
FRONTEND_REGISTRY = "`frontend/components/helpers/callbacks/index.ts`"

# Kdo buňku vykresluje.
BACKEND, FRONTEND, DROPPED, NOT_A_CALLBACK, MISSING = (
    "backend", "frontend", "zahozeno", "není callback", "nikdo",
)

# Jména v `callback.php`, která nejsou callbacky gridu. Mají tam stejnou
# viditelnost jako callbacky, ale grid je nikdy nepojmenuje — jsou to
# pomocné funkce, které volají callbacky samy.
HELPERS = {
    "is_backend_callback": "rozhoduje, kdo callback vykreslí",
    "device_active_link_url_prepare": "staví URL pro `device_active_links`",
    "get_comment_ap": "čte komentář adresního bodu pro `comments_field`",
    "get_comment_user": "čte komentář uživatele pro `comments_field`",
}

# Moduly, které se ruší (kapitola 8.2). Callback, který patří jen jim,
# se do nové verze nepřenáší — i když ho frontend dnes umí.
DROPPED_PREFIXES = {
    "ulogd_": "modul `ulogd` se ruší",
    "phone_invoice": "telefonní faktury se ruší",
    "phone_number_field": "telefonní faktury se ruší",
    "phone_private_checkbox": "telefonní faktury se ruší",
    "phone_period_field": "telefonní faktury se ruší",
    "autobackup_": "modul zálohování přes rozhraní se ruší",
}

# Callbacky, které zná jen frontend. Nejsou to jména z gridu — jsou to
# pomocné funkce registru, které si frontend volá sám.
FRONTEND_ONLY_HELPERS = {
    "networkSize": "pomocná funkce registru, grid ji nepojmenuje",
    "numberFormat": "pomocná funkce registru, grid ji nepojmenuje",
    "comment_html": "vykresluje výstup `comments_field`, grid ji nepojmenuje",
}

# --- Filtr -----------------------------------------------------------------

# Nová jména operátorů a jejich protějšek v číselníku `Filter_form::$opers`.
# Dvojí mapování na `eq` není nedopatření: stará verze rozlišovala
# `LIKE '{v}'` (bez ohledu na velikost písmen) a `= '{v}'`, protože v MySQL
# o tom rozhodoval operátor. V Postgresu o tom rozhoduje typ sloupce —
# `citext` na identitě (kapitola 5.8) —, takže operátor zůstává jeden.
OPERATORS = [
    # (jméno, legacy kód, co dělá, kolik hodnot bere)
    ("eq", [3, 5], "rovná se", 1),
    ("neq", [4, 6], "nerovná se", 1),
    ("lt", [7], "menší než", 1),
    ("lte", [8], "menší nebo rovno", 1),
    ("gt", [9], "větší než", 1),
    ("gte", [10], "větší nebo rovno", 1),
    ("contains", [1], "obsahuje podřetězec", 1),
    ("not_contains", [2], "neobsahuje podřetězec", 1),
    ("starts_with", [], "začíná na", 1),
    ("ends_with", [], "končí na", 1),
    ("in", [], "je jedna z hodnot", "n"),
    ("not_in", [], "není žádná z hodnot", "n"),
    ("between", [], "v rozsahu včetně krajů", 2),
    ("is_null", [15], "prázdné", 0),
    ("not_null", [16], "neprázdné", 0),
    ("bit_set", [11], "bit je nastavený", 1),
    ("bit_clear", [12], "bit není nastavený", 1),
    ("in_subnet", [13], "adresa patří do podsítě", 1),
    ("not_in_subnet", [14], "adresa nepatří do podsítě", 1),
    ("has_any", [], "seznam v buňce obsahuje hodnotu", 1),
]

# Co smí který typ sloupce. Vychází z `Filter_form::$operation_types`;
# rozdíly proti staré verzi jsou vypsané v `NEW_FOR_TYPE`.
TYPE_OPERATORS = {
    "text": ["contains", "not_contains", "eq", "neq", "starts_with",
             "ends_with", "is_null", "not_null"],
    "number": ["eq", "neq", "lt", "lte", "gt", "gte", "between", "in",
               "not_in", "is_null", "not_null"],
    "date": ["eq", "neq", "lt", "lte", "gt", "gte", "between", "is_null",
             "not_null"],
    "select": ["eq", "neq", "in", "not_in", "is_null", "not_null"],
    "combo": ["eq", "neq", "contains", "not_contains", "in", "not_in"],
    "select_number": ["eq", "neq", "lt", "lte", "gt", "gte", "in", "not_in"],
    "bit": ["bit_set", "bit_clear"],
    "network_address": ["eq", "neq", "contains", "not_contains", "in_subnet",
                        "not_in_subnet", "is_null", "not_null"],
    "boolean": ["eq"],
    "value_list": ["has_any", "is_null", "not_null"],
}

# Operátory, které u daného typu v číselníku staré verze nebyly. Každý má
# důvod — jinak by se přidávat neměly, protože rozšiřují plochu filtru.
NEW_FOR_TYPE = {
    ("text", "starts_with"): "`pg_trgm` index zvládne předponu levněji než `contains`",
    ("text", "ends_with"): "protějšek k `starts_with`",
    ("number", "between"): "rozsah se dnes skládá ze dvou podmínek, uložený pohled ho má mít jako jednu",
    ("date", "between"): "totéž pro období",
    ("number", "in"): "výčet ID bez opakování podmínky",
    ("number", "not_in"): "protějšek k `in`",
    ("select", "in"): "výčet voleb bez opakování podmínky",
    ("select", "not_in"): "protějšek k `in`",
    ("select", "is_null"): "volba bez hodnoty je legitimní dotaz",
    ("select", "not_null"): "protějšek k `is_null`",
    ("select_number", "in"): "výčet voleb bez opakování podmínky",
    ("select_number", "not_in"): "protějšek k `in`",
    ("combo", "in"): "výčet voleb bez opakování podmínky",
    ("combo", "not_in"): "protějšek k `in`",
    ("number", "is_null"): "číslo bez hodnoty je legitimní dotaz",
    ("number", "not_null"): "protějšek k `is_null`",
    ("boolean", "eq"): "typ v číselníku staré verze nebyl, `bit` ho zastupoval",
    ("value_list", "has_any"): "seznam v buňce se jinak než obsažením filtrovat nedá",
    ("value_list", "is_null"): "buňka bez jediné hodnoty je legitimní dotaz; `array_agg` pod levým spojením vrací `NULL`, ne prázdné pole",
    ("value_list", "not_null"): "protějšek k `is_null`",
}

# `boolean` ve staré verzi není — pravdivostní sloupec se filtroval jako
# `select` s volbami ano/ne. V novém kontraktu má vlastní typ, aby se dal
# vykreslit přepínačem.
NEW_TYPES = {
    "boolean": "stará verze ho filtrovala jako `select` s volbami ano/ne",
    # Buňka, ve které je víc hodnot než jedna — přesměrování člena, VLANy
    # portu. Stará verze je slila do textu a filtrovala podřetězcem, takže
    # `DB` našlo i `DBG` a dotaz závisel na jazyku popisků.
    "value_list": "buňka s víc hodnotami; podřetězec v slitém textu není filtr",
}
