# -*- coding: utf-8 -*-
"""Katalog oprávnění a audit převodu ACL (F2.4).

    python3 docs/permissions/build.py

Sloučí dvě pravdy o oprávněních staré verze:

* `application/vendors/axo_doc/axo_doc.xml` — co se v kódu **kontroluje**,
* živé tabulky `axo`/`aco`/`acl` — co je v produkci **uděleno**.

Ani jedna nestačí sama: dokumentace nezná sedmnáct oprávnění, která
v produkci jsou, a naopak jmenuje pět, která tam nejsou. Katalog je proto
jejich sjednocení a rozdíly jdou do reportu, ne pod stůl.

Zapisuje `legacy-acl.json` (snímek živých pravidel), seed katalogu do
`database/seeders/data/permissions.php` a `README.md` s auditem.
"""
import importlib.util
import json
import os
import subprocess
import xml.etree.ElementTree as ET

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, "..", ".."))
SNAPSHOT = os.path.join(HERE, "legacy-acl.json")
CATALOGUE = os.path.join(ROOT, "database", "seeders", "data", "permissions.php")

spec = importlib.util.spec_from_file_location("rules", os.path.join(HERE, "rules.py"))
rules = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rules)

CONTAINER = os.environ.get("FN_DB_CONTAINER", "freenetis-db-1")
DATABASE = os.environ.get("FN_DB_NAME", "freenetis")
USER = os.environ.get("FN_DB_USER", "freenetis")
PASSWORD = os.environ.get("FN_DB_PASSWORD", "freenetis")


def query(sql):
    proc = subprocess.run(
        ["docker", "exec", "-i", CONTAINER, "mysql", "-u" + USER, "-p" + PASSWORD,
         DATABASE, "--batch", "--skip-column-names", "-e", sql],
        capture_output=True,
    )
    if proc.returncode != 0:
        raise SystemExit(proc.stderr.decode("utf-8", "replace"))
    return [line.split("\t") for line in proc.stdout.decode("utf-8", "replace").split("\n") if line]


def documented():
    """(sekce, hodnota, akce, vlastní) kontrolované v kódu."""
    path = os.path.join(ROOT, "application", "vendors", "axo_doc", "axo_doc.xml")
    out = set()
    for axo in ET.parse(path).getroot().iter("axo"):
        section = axo.get("section")
        section = rules.SECTION_FIXES.get(section, (section, None))[0]
        out.add((section, axo.get("value"), axo.get("action"), axo.get("own") == "true"))
    return out


def snapshot():
    """Živé skupiny, pravidla a jejich rozpad na jednotlivá oprávnění."""
    groups = [
        {"id": int(r[0]), "parent_id": int(r[1]), "name": r[2], "value": r[3]}
        for r in query("SELECT id, parent_id, name, value FROM aro_groups ORDER BY id")
    ]

    rows = query("""
        SELECT a.id, g.group_id, x.section_value, x.value, c.value
        FROM acl a
        JOIN aro_groups_map g ON g.acl_id = a.id
        JOIN axo_map x ON x.acl_id = a.id
        JOIN aco_map c ON c.acl_id = a.id
        ORDER BY a.id
    """)

    granted = []
    for acl_id, group_id, section, value, aco in rows:
        action, scope = aco.rsplit("_", 1)
        granted.append({
            "acl_id": int(acl_id),
            "group_id": int(group_id),
            "section": section,
            "value": value,
            "action": action,
            "own": scope == "own",
        })

    assignments = int(query("SELECT COUNT(*) FROM groups_aro_map")[0][0])
    axos = {(r[0], r[1]) for r in query("SELECT section_value, value FROM axo")}

    return {
        "groups": groups,
        "granted": granted,
        "user_assignments": assignments,
        "axos": sorted(list(pair) for pair in axos),
    }


def ancestors(groups):
    """Předci skupiny tak, jak si je počítá `groups_aro_map.php:59`.

    Předek se do množiny přidá, jen když sám má nenulového rodiče — kořen
    se do dědičnosti nikdy nezapočítá a jeho pravidlo platí jen pro jeho
    vlastní členy.
    """
    parent = {g["id"]: g["parent_id"] for g in groups}
    out = {}
    for group_id in parent:
        chain, current = [], group_id
        while current in parent and parent[current] != 0:
            current = parent[current]
            if parent.get(current, 0) != 0:
                chain.append(current)
        out[group_id] = chain
    return out


def decided():
    """Oprávnění, která stará verze nemá a nová o nich rozhodla (N5)."""
    path = os.path.join(ROOT, "database", "seeders", "data",
                        "permissions-decided.php")
    with open(path, encoding="utf-8") as fh:
        return [line.strip().strip("',") for line in fh
                if line.strip().startswith("'")]


def main():
    live = snapshot()
    with open(SNAPSHOT, "w", encoding="utf-8") as fh:
        json.dump(live, fh, ensure_ascii=False, indent=1)
        fh.write("\n")

    doc = documented()
    live_axos = {(s, v) for s, v in live["axos"]}
    doc_axos = {(s, v) for s, v, _, _ in doc}

    granted = {(g["section"], g["value"], g["action"], g["own"]) for g in live["granted"]}
    catalogue = sorted(
        {rules.permission_name(*entry) for entry in doc | granted}
    )

    with open(CATALOGUE, "w", encoding="utf-8") as fh:
        fh.write("<?php\n\ndeclare(strict_types=1);\n\n")
        fh.write("/*\n * Generovaný soubor — needitovat ručně.\n"
                 " * Vzniká příkazem `python3 docs/permissions/build.py`.\n */\n\n")
        fh.write("return [\n")
        for name in catalogue:
            fh.write("    '%s',\n" % name)
        fh.write("];\n")

    inherited = ancestors(live["groups"])

    # Role dostane oprávnění jednou, i když k ní vede víc pravidel: spatie
    # má `role_has_permissions` klíčované dvojicí, víc řádků tam nevznikne.
    pairs = set()
    for rule in live["granted"]:
        name = rules.permission_name(
            rule["section"], rule["value"], rule["action"], rule["own"])
        pairs.add((rule["group_id"], name))
        for other in live["groups"]:
            if rule["group_id"] in inherited.get(other["id"], []):
                pairs.add((other["id"], name))
    flattened = len(pairs)

    readme(live, doc, live_axos, doc_axos, catalogue, granted, inherited, flattened)
    print("katalog: %d oprávnění | živých pravidel: %d | po zploštění: %d"
          % (len(catalogue), len(live["granted"]), flattened))


def readme(live, doc, live_axos, doc_axos, catalogue, granted, inherited, flattened):
    depth = max(len(chain) for chain in inherited.values()) if inherited else 0
    out = [
        "# Katalog oprávnění a audit ACL (F2.4)", "",
        "**Generovaný soubor — needitovat ručně.** Vzniká příkazem:", "",
        "```bash", "python3 docs/permissions/build.py", "```", "",
        "Oprávnění staré verze mají dvě pravdy a ani jedna nestačí sama: "
        "`axo_doc.xml` říká, co se v kódu **kontroluje**, a tabulky "
        "`axo`/`aco`/`acl`, co je v produkci **uděleno**. Katalog "
        "(`database/seeders/data/permissions.php`) je jejich sjednocení — "
        "**%d oprávnění**." % len(catalogue), "",
        "## Jméno oprávnění nese sekci, ne jen hodnotu", "",
        "Sedmnáct hodnot se opakuje ve víc sekcích a znamenají různá práva: "
        "`Members_Controller.members` je členská agenda, "
        "`Notifications_Controller.members` jen notifikace. Pojmenovat obojí "
        "`members.*` by je slilo dohromady, takže jméno vzniká ze sekce "
        "i hodnoty a sekce se vynechá jen tam, kde se s hodnotou kryje:", "",
        "| ve staré verzi | nově |", "| --- | --- |",
        "| `Members_Controller` × `members` × `edit_all` | `members.edit` |",
        "| `Members_Controller` × `members` × `edit_own` | `members.edit.own` |",
        "| `Notifications_Controller` × `members` × `edit_all` | `notifications.members.edit` |",
        "", "Zdroj: %s, %s." % (rules.PLAN, rules.DECIDED), "",
        "## Co dokumentace a produkce nevědí o sobě navzájem", "",
        "### V produkci, ale nedokumentované (%d)" % len(live_axos - doc_axos), "",
    ]
    for section, value in sorted(live_axos - doc_axos):
        out.append("- `%s` × `%s`" % (section, value))
    out += ["", "Kdyby katalog vycházel jen z `axo_doc.xml`, jak plán původně "
            "psal, tahle oprávnění by zmizela a s nimi přístupy, které na nich "
            "stojí.", "",
            "### Dokumentované, ale v produkci chybí (%d)" % len(doc_axos - live_axos), ""]
    for section, value in sorted(doc_axos - live_axos):
        note = rules.SECTIONS_NOT_IN_PRODUCTION.get(section, "")
        out.append("- `%s` × `%s`%s" % (section, value, " — " + note if note else ""))
    out += ["", "Tři sekce měly v `axo_doc.xml` překlep nebo jinou velikost "
            "písmen; opravuje je `rules.py` podle živých dat, protože podle "
            "nich se ptá běžící aplikace:", "",
            "| v dokumentaci | živá data | co bylo špatně |", "| --- | --- | --- |"]
    for wrong, (right, why) in sorted(rules.SECTION_FIXES.items()):
        out.append("| `%s` | `%s` | %s |" % (wrong, right, why))

    out += ["", "## Skupiny jsou strom, role spatie jsou ploché", "",
            "`aro_groups` je strom o %d skupinách a hloubce %d a **pravidlo "
            "rodiče platí pro potomky** — `has_access()` si k uživatelově "
            "skupině dopočítá všechny její předky "
            "(`models/groups_aro_map.php:59`). spatie hierarchii rolí nezná, "
            "takže převod musí dědičnost **zploštit**: role dostane svá "
            "oprávnění a navíc všechna oprávnění svých předků."
            % (len(live["groups"]), depth), "",
            "Dnešních **%d udělení** (pravidlo × skupina × akce) se tím "
            "rozpadne na **%d** dvojic role × oprávnění — tolik řádků "
            "zapíše převod do `role_has_permissions` a tolik jich hlásí "
            "jeho protokol." % (len(live["granted"]), flattened), "",
            "**Co se tím ztrácí:** po zploštění se změna u rodičovské role "
            "nepropíše potomkům. Je to vědomá cena za to, že spatie je "
            "úložiště pod Policies (%s), a převod ji musí vypsat do reportu."
            % rules.PLAN, "",
            "## Čísla převodu", "",
            "| co | kolik |", "| --- | ---: |",
            "| skupin (`aro_groups` → `roles`) | %d |" % len(live["groups"]),
            "| přiřazení uživatelů (`groups_aro_map` → `model_has_roles`) | %d |"
            % live["user_assignments"],
            "| udělení před zploštěním | %d |" % len(live["granted"]),
            "| udělení po zploštění | %d |" % flattened,
            "| oprávnění v katalogu | %d |" % len(catalogue),
            "| oprávnění, o kterých rozhodla nová verze (`permissions-decided.php`) | %d |"
            % len(decided()),
            "| oprávnění, se kterými pracuje `PermissionSeeder` | %d |"
            % (len(catalogue) + len(decided())),
            "", "Samotný převod dat dělá `freenetis:legacy:*` ve fázi 2b "
            "(F2b.4), protože potřebuje druhé připojení do staré MySQL. "
            "Tohle je jeho zadání a kontrolní čísla.", ""]

    with open(os.path.join(HERE, "README.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(out))


if __name__ == "__main__":
    main()
