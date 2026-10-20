# -*- coding: utf-8 -*-
"""Rozhodnutí o katalogu oprávnění (F2.4).

Jméno oprávnění musí nést **sekci i hodnotu**, ne jen hodnotu. Sedmnáct
hodnot se ve staré verzi opakuje ve víc sekcích a `Members_Controller.members`
je jiné právo než `Notifications_Controller.members` — pojmenovat obojí
`members.*` by je slilo a rozdalo členská práva tomu, kdo má jen notifikace.
"""

DECIDED = "rozhodnuto 2026-10-20"
PLAN = "kapitola 5.5"

# `axo_doc.xml` má u tří sekcí překlep nebo jinou velikost písmen než živá
# data. Živá data rozhodují — podle nich se ptá běžící aplikace.
SECTION_FIXES = {
    "Dns_Contoller": ("Dns_Controller", "chybějící `r` v `Controller`"),
    "Ip_addressess_Controller": ("Ip_addresses_Controller", "tři `s` v `addresses`"),
    "Connection_requests_Controller": ("Connection_Requests_Controller",
                                       "jiná velikost písmen než v živých datech"),
}

# Sekce, která v produkci není a v dokumentaci ano. Modul VoIP tahle
# instalace nemá; oprávnění ale v kódu existuje, takže do katalogu patří.
SECTIONS_NOT_IN_PRODUCTION = {
    "VoIP_Controller": "modul VoIP tahle instalace nemá, v kódu ale je",
}

ACTIONS = ("view", "new", "edit", "delete")

SUFFIX_OWN = "own"


def resource_of(section):
    """`Members_Controller` → `members`."""
    name = section
    for tail in ("_Controller", "_Contoller"):
        if name.endswith(tail):
            name = name[: -len(tail)]
    return name.lower()


def permission_name(section, value, action, own):
    """Jméno oprávnění; sekce se vynechá jen tam, kde se kryje s hodnotou."""
    resource = resource_of(section)
    parts = [resource] if resource == value.lower() else [resource, value.lower()]
    parts.append(action)
    if own:
        parts.append(SUFFIX_OWN)
    return ".".join(parts)
