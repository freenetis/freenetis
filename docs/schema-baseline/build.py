# -*- coding: utf-8 -*-
"""Zadání schématu pro baseline migraci (F1.2, F1.3).

    python3 docs/schema-baseline/build.py

Spojí snímek staré databáze (`legacy-schema.json`, vzniká `introspect.py`)
s rozhodnutími z `rules.py` a zapíše vedle sebe markdown a
`schema-baseline.json`. Nic nerozhoduje sám: co pravidlo nepokrývá, skončí
v sekci „Čeká na rozhodnutí“.
"""
import importlib.util
import json
import os

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, "..", ".."))
SNAPSHOT = os.path.join(HERE, "legacy-schema.json")

spec = importlib.util.spec_from_file_location("rules", os.path.join(HERE, "rules.py"))
rules = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rules)

INTEGER_TYPES = ("tinyint", "smallint", "mediumint", "int", "bigint")
BASELINE_VERDICTS = (rules.PORT,)


def verdict_for(name):
    return rules.TABLES.get(name, rules.TABLE_DEFAULT)


def default_rule(key):
    for rule_key, pg_type, reason, source in rules.DEFAULTS:
        if rule_key == key:
            return pg_type, reason, source
    raise KeyError(key)


def is_identifier(table, column):
    if column["data_type"] not in INTEGER_TYPES:
        return False
    if "auto_increment" in column["extra"]:
        return True
    name = column["name"]
    return name == "id" or name.endswith("_id")


def target_type(table, column):
    """Vrátí (typ, důvod, zdroj, rozhodnuto)."""
    explicit = rules.COLUMNS.get((table["name"], column["name"]))
    if explicit is not None:
        return explicit + (True,)

    if is_identifier(table, column):
        return rules.IDENTIFIER + (True,)

    kind = column["data_type"]
    if kind == "tinyint":
        not_a_boolean = rules.NOT_A_BOOLEAN.get((table["name"], column["name"]))
        if not_a_boolean is not None:
            return "smallint", not_a_boolean, rules.ENUMS_SOURCE, True

        boolean = rules.is_boolean(column)
        key = "tinyint" if boolean else ("tinyint-state" if boolean is False else "tinyint-empty")
        pg_type, reason, source = default_rule(key)
        return pg_type, reason, source, True

    if kind in ("double", "float", "decimal"):
        return "double precision", "", rules.SNAPSHOT, False

    pg_type, reason, source = default_rule(kind)
    if pg_type in ("varchar", "char") and column["char_length"]:
        pg_type = "%s(%d)" % (pg_type, column["char_length"])
    return pg_type, reason, source, True


def nullability(column, in_added_key=False):
    """Cílová nullabilita a důvod, pokud se proti staré liší."""
    if in_added_key:
        return False, "patří do primárního klíče, který baseline doplňuje, " \
                      "a ten NULL nepřipouští"

    zero_dates = int(column["probe"].get("zero_dates") or 0)
    if zero_dates and not column["nullable"]:
        return True, "`0000-00-00` v %s se převádí na NULL, takže sloupec " \
                     "musí NULL připouštět" % rows_in_czech(zero_dates)
    return column["nullable"], ""


def rows_in_czech(count):
    return "jednom řádku" if count == 1 else "%d řádcích" % count


def links_in_czech(count):
    if count == 1:
        return "Je to jedna vazba"
    if count < 5:
        return "Jsou to %d vazby" % count
    return "Je jich %d" % count


def collation_for(table, column):
    if (table["name"], column["name"]) in rules.SORTED_AS_NAMES:
        return rules.ICU_COLLATION
    return ""


def build():
    data = json.load(open(SNAPSHOT, encoding="utf-8"))
    tables, open_columns = [], []

    for raw in data["tables"]:
        if raw["is_view"]:
            continue
        verdict, reason, source = verdict_for(raw["name"])
        table = {
            "name": raw["name"],
            "verdict": verdict,
            "reason": reason,
            "source": source,
            "rows": raw["rows"],
            "engine": raw["engine"],
            "primary_key": next((i["columns"] for i in raw["indexes"] if i["primary"]),
                                rules.PRIMARY_KEYS.get(raw["name"], ([], ""))[0]),
            "primary_key_added": not any(i["primary"] for i in raw["indexes"]),
            "foreign_keys": raw["foreign_keys"],
            "unique": [i["columns"] for i in raw["indexes"] if i["unique"] and not i["primary"]],
            "indexes": [i["columns"] for i in raw["indexes"]
                        if not i["unique"] and not i["primary"]],
            "columns": [],
        }
        if verdict in BASELINE_VERDICTS:
            for column in raw["columns"]:
                if (raw["name"], column["name"]) in rules.DROPPED_COLUMNS:
                    continue
                pg_type, type_reason, type_source, decided = target_type(raw, column)
                nullable, null_reason = nullability(
                    column,
                    raw["name"] in rules.PRIMARY_KEYS
                    and column["name"] in rules.PRIMARY_KEYS[raw["name"]][0],
                )
                if (raw["name"], column["name"]) in rules.NULLABLE:
                    nullable, null_reason = True, rules.NULLABLE[(raw["name"], column["name"])][0]
                entry = {
                    "name": column["name"],
                    "legacy_type": column["column_type"],
                    "type": pg_type,
                    "nullable": nullable,
                    "null_reason": null_reason,
                    "default": column["default"],
                    "collation": collation_for(raw, column),
                    "reason": type_reason,
                    "source": type_source,
                    "decided": decided,
                    "identity": "auto_increment" in column["extra"],
                    "legacy_length": column["char_length"],
                    "used_length": (int(column["probe"]["max_length"])
                                    if column["probe"].get("max_length") else None),
                }
                table["columns"].append(entry)
                if not decided:
                    open_columns.append("%s.%s (%s)" % (raw["name"], column["name"],
                                                        column["column_type"]))
        table["soft_deletes"] = (raw["name"] in rules.SOFT_DELETES
                                 and verdict in BASELINE_VERDICTS)
        if table["soft_deletes"]:
            table["columns"].append({
                "name": "deleted_at",
                "legacy_type": "—",
                "type": "timestamptz",
                "nullable": True,
                "null_reason": "",
                "default": None,
                "collation": "",
                "reason": "měkké mazání: " + rules.SOFT_DELETES[raw["name"]],
                "source": rules.SOFT_DELETES_SOURCES.get(raw["name"], rules.SOFT_DELETES_SOURCE),
                "decided": True,
                "identity": False,
                "legacy_length": None,
                "used_length": None,
            })
        if table["soft_deletes"] and raw["name"] in rules.ARCHIVED_BY:
            for name, pg_type, reason in (
                ("deleted_by", "bigint", "kdo záznam archivoval"),
                ("deleted_note", "varchar(254)", "proč byl záznam archivován"),
            ):
                table["columns"].append({
                    "name": name,
                    "legacy_type": "—",
                    "type": pg_type,
                    "nullable": True,
                    "null_reason": "",
                    "default": None,
                    "collation": "",
                    "reason": "archiv: " + reason,
                    "source": rules.ARCHIVED_BY[raw["name"]],
                    "decided": True,
                    "identity": False,
                    "legacy_length": None,
                    "used_length": None,
                })

        tables.append(table)

    model = {"schema_version": data["schema_version"], "schema_lock": rules.LOCK, "tables": tables}
    retarget_foreign_keys(model)
    add_archivers(model)
    add_unique_indexes(model)
    keep_indexes(model)
    add_tenants(model)
    add_optional_tenants(model)
    add_operators(model)
    return model, open_columns


def reference(table, name, target, on_delete, reason="", null_reason=""):
    """Sloupec s cizím klíčem a indexem, který stará verze nemá."""
    table["columns"].append({
        "name": name, "legacy_type": "—", "type": "bigint",
        "nullable": null_reason != "", "null_reason": null_reason,
        "default": None, "collation": "", "reason": reason,
        "source": rules.OPERATORS_SOURCE, "decided": True, "identity": False,
        "legacy_length": None, "used_length": None,
    })
    table["foreign_keys"].append({
        "name": "%s_%s_foreign" % (table["name"], name), "column": name,
        "references": {"table": target, "column": "id"},
        "on_delete": on_delete, "on_update": "RESTRICT",
    })
    table["foreign_keys"].sort(key=lambda fk: fk["column"])
    table["indexes"] = sorted(table["indexes"] + [[name]])


def without_columns(table, names):
    table["columns"] = [c for c in table["columns"] if c["name"] not in names]
    table["foreign_keys"] = [fk for fk in table["foreign_keys"] if fk["column"] not in names]
    for kind in ("indexes", "unique"):
        table[kind] = [index for index in table[kind] if not set(index) & set(names)]


def add_operators(model):
    """Co je čí: `operator_id` u peněz a vztah místo člena u členství."""
    tables = {t["name"]: t for t in model["tables"]}
    without_columns(tables["members"], rules.MOVED_TO_AFFILIATION)
    for name, null_reason in rules.OPERATOR_OWNED.items():
        reference(tables[name], "operator_id", "operators", "RESTRICT",
                  "provozovatel, kterému řádek patří", null_reason)
    for name, replaced, column, on_delete, null_reason in rules.AFFILIATED:
        if replaced is not None:
            without_columns(tables[name], [replaced])
        reference(tables[name], column, "affiliations", on_delete,
                  "vztah k provozovateli" + (", místo `%s`" % replaced if replaced else ""), null_reason)
    for (name, column) in rules.OPERATOR_UNIQUE_INDEXES:
        unique = tables[name]["unique"]
        unique[unique.index(["tenant_id", column])] = ["operator_id", column]
    for name in rules.SAME_OPERATOR_KEYS:
        tables[name]["unique"] = sorted(tables[name]["unique"] + [["id", "operator_id"]])


def is_tenanted(table):
    return (bool(table["columns"]) and table["name"] not in rules.SHARED_TABLES
            and table["name"] not in rules.GLOBAL_TABLES)


def add_tenants(model):
    """Tabulka dat tenanta dostane `tenant_id`; jedinečnost platí v tenantu."""
    for table in model["tables"]:
        if not is_tenanted(table):
            continue
        table["columns"].append({
            "name": "tenant_id",
            "legacy_type": "—",
            "type": "bigint",
            "nullable": False,
            "null_reason": "",
            "default": None,
            "collation": "",
            "reason": "tenant, kterému řádek patří",
            "source": rules.TENANTS_SOURCE,
            "decided": True,
            "identity": False,
            "legacy_length": None,
            "used_length": None,
        })
        table["foreign_keys"].append({
            "name": "%s_tenant_id_foreign" % table["name"],
            "column": "tenant_id",
            "references": {"table": "tenants", "column": "id"},
            "on_delete": "RESTRICT",
            "on_update": "RESTRICT",
        })
        table["foreign_keys"].sort(key=lambda fk: fk["column"])
        table["unique"] = sorted(
            index if (table["name"], index[0]) in rules.GLOBAL_UNIQUE_INDEXES and len(index) == 1
            else ["tenant_id"] + index
            for index in table["unique"]
        )


def add_optional_tenants(model):
    """Globální tabulka, jejíž řádek může jmenovat tenanta."""
    for table in model["tables"]:
        if table["name"] not in rules.OPTIONAL_TENANT:
            continue
        table["columns"].append({
            "name": "tenant_id",
            "legacy_type": "—",
            "type": "bigint",
            "nullable": True,
            "null_reason": rules.OPTIONAL_TENANT[table["name"]],
            "default": None,
            "collation": "",
            "reason": rules.OPTIONAL_TENANT[table["name"]],
            "source": rules.TENANTS_SOURCE,
            "decided": True,
            "identity": False,
            "legacy_length": None,
            "used_length": None,
        })
        table["foreign_keys"].append({
            "name": "%s_tenant_id_foreign" % table["name"],
            "column": "tenant_id",
            "references": {"table": "tenants", "column": "id"},
            "on_delete": "RESTRICT",
            "on_update": "RESTRICT",
        })
        table["foreign_keys"].sort(key=lambda fk: fk["column"])


def add_archivers(model):
    """Kdo záznam archivoval, ukazuje na uživatele; jeho smazání údaj vymaže."""
    for table in model["tables"]:
        if table["soft_deletes"] and table["name"] in rules.ARCHIVED_BY:
            table["foreign_keys"].append({
                "name": "%s_deleted_by_foreign" % table["name"],
                "column": "deleted_by",
                "references": {"table": "users", "column": "id"},
                "on_delete": "SET NULL",
                "on_update": "RESTRICT",
            })
            table["foreign_keys"].sort(key=lambda fk: fk["column"])


def retarget_foreign_keys(model):
    """Z vazeb staré verze udělá cílový seznam: zaniklé pryč, chybějící dovnitř."""
    baseline = {t["name"] for t in model["tables"] if t["columns"]}
    missing = {}
    for table_name, column_name, target, gone in missing_foreign_keys(model):
        if target is not None and not gone:
            missing.setdefault(table_name, []).append((column_name, target))

    for table in model["tables"]:
        if not table["columns"]:
            table["foreign_keys"] = []
            continue
        columns = {c["name"] for c in table["columns"]}
        kept, seen = [], set()
        for fk in table["foreign_keys"]:
            if fk["references"]["table"] not in baseline or fk["column"] not in columns:
                continue
            if fk["column"] in seen:
                continue
            seen.add(fk["column"])
            kept.append(fk)
        for fk in kept:
            retargeted = rules.RETARGETED.get((table["name"], fk["column"]))
            if retargeted is not None:
                fk["references"]["table"] = retargeted[0]
                fk["retargeted"] = True

        for column_name, target in missing.get(table["name"], []):
            if column_name in seen:
                continue
            seen.add(column_name)
            kept.append({
                "name": None,
                "column": column_name,
                "references": {"table": target, "column": "id"},
                "on_delete": "NO ACTION",
                "on_update": "NO ACTION",
                "added": True,
            })
        table["foreign_keys"] = sorted(kept, key=lambda fk: fk["column"])


def keep_indexes(model):
    """Indexy staré verze bez zaniklých sloupců, bez zrušených a s doplněnými."""
    for table in model["tables"]:
        if not table["columns"]:
            table["indexes"] = []
            continue
        columns = {c["name"] for c in table["columns"]}
        kept = []
        for index in table["indexes"]:
            dropped = len(index) == 1 and (table["name"], index[0]) in rules.DROPPED_INDEXES
            if set(index) <= columns and index not in kept and not dropped:
                kept.append(index)
        for (table_name, column_name) in rules.ADDED_INDEXES:
            if table_name == table["name"] and column_name in columns and [column_name] not in kept:
                kept.append([column_name])
        table["indexes"] = sorted(kept)


def add_unique_indexes(model):
    """Unikátní indexy staré verze bez zaniklých sloupců, plus doplněné."""
    for table in model["tables"]:
        if not table["columns"]:
            table["unique"] = []
            continue
        columns = {c["name"] for c in table["columns"]}
        kept = []
        for index in table["unique"]:
            dropped = len(index) == 1 and (table["name"], index[0]) in rules.DROPPED_UNIQUE_INDEXES
            if dropped and index not in table["indexes"]:
                table["indexes"] = sorted(table["indexes"] + [index])
            if set(index) <= columns and index not in kept and not dropped:
                kept.append(index)
        for (table_name, column_name) in rules.UNIQUE_INDEXES:
            if table_name == table["name"] and [column_name] not in kept:
                kept.append([column_name])
        table["unique"] = sorted(kept)


def dangling_foreign_keys(model):
    """Deklarované klíče, jejichž cílová tabulka v novém schématu nevzniká."""
    baseline = {t["name"] for t in model["tables"] if t["columns"]} | {"tenants", "operators", "affiliations"}
    fate = {t["name"]: t["verdict"] for t in model["tables"]}
    out = []
    for table in sorted(model["tables"], key=lambda t: t["name"]):
        if not table["columns"]:
            continue
        for fk in table["foreign_keys"]:
            target = fk["references"]["table"]
            if target not in baseline:
                out.append((table["name"], fk["column"], target,
                            fate.get(target, rules.OPEN)))
    return out


def missing_foreign_keys(model):
    """Sloupce `*_id`, na kterých dnes cizí klíč není."""
    names = {t["name"] for t in model["tables"]}
    baseline = {t["name"] for t in model["tables"] if t["columns"]}
    out = []
    for table in sorted(model["tables"], key=lambda t: t["name"]):
        declared = {fk["column"] for fk in table["foreign_keys"]}
        for column in table["columns"]:
            name = column["name"]
            if not name.endswith("_id") or name in declared:
                continue
            if (table["name"], name) in rules.POLYMORPHIC:
                continue
            if (table["name"], name) in rules.NOT_A_REFERENCE:
                continue
            target = resolve_target(table["name"], name, names)
            out.append((table["name"], name, target,
                        target is not None and target not in baseline))
    return out


def resolve_target(table_name, column_name, names):
    """Tabulka, na kterou sloupec `*_id` podle jména míří."""
    stem = column_name[:-3]
    if column_name == "parent_id":
        return table_name
    candidates = [stem + "s", stem]
    tail = stem.rsplit("_", 1)[-1]
    candidates += [tail + "s", tail]
    for candidate in candidates:
        if candidate == table_name or candidate in names:
            return candidate
    return None


def md_tables(model):
    out = ["# Tabulky (F1.2)", "",
           "**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` "
           "příkazem `python3 docs/schema-baseline/build.py`.", "",
           "Verdikt na každou tabulku staré databáze. Baseline staví jen "
           "tabulky `port`. `Převést a zahodit` znamená, že data z tabulky "
           "někam přejdou (oprávnění do spatie, `filter_queries` do "
           "`grid_views`, `config` do settings), ale tabulka sama v novém "
           "schématu nevzniká — čte ji `freenetis:legacy:*` ze staré MySQL.", "",
           "| tabulka | řádků | PK | FK | verdikt | proč | zdroj |",
           "| --- | ---: | --- | ---: | --- | --- | --- |"]
    for table in sorted(model["tables"], key=lambda t: (t["verdict"], t["name"])):
        pk = ", ".join("`%s`" % c for c in table["primary_key"]) or "**chybí**"
        if table.get("primary_key_added") and table["primary_key"]:
            pk += " *(doplněn)*"
        out.append("| `%s` | %d | %s | %d | **%s** | %s | %s |"
                   % (table["name"], table["rows"], pk, len(table["foreign_keys"]),
                      table["verdict"], table["reason"] or "—", table["source"] or "—"))
    return "\n".join(out) + "\n"


def md_columns(model):
    out = ["# Sloupce (F1.2, F1.3)", "",
           "**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` "
           "příkazem `python3 docs/schema-baseline/build.py`.", "",
           "Cílový typ každého sloupce, který jde do baseline. Sloupce "
           "zahozených tabulek tu nejsou — v novém schématu nevzniknou.", "",
           "`null` je cílová nullabilita; kde se liší od staré, stojí důvod "
           "u sloupce. `řazení` je kolace ICU pro sloupce, které se řadí jako "
           "jména (F1.3).", ""]
    for table in sorted(model["tables"], key=lambda t: t["name"]):
        if not table["columns"]:
            continue
        out.append("## `%s`" % table["name"])
        out.append("")
        out.append("| sloupec | dnes | nově | null | řazení | proč |")
        out.append("| --- | --- | --- | --- | --- | --- |")
        for column in table["columns"]:
            reason = column["reason"]
            if column["null_reason"]:
                reason = (reason + "; " if reason else "") + column["null_reason"]
            if not column["decided"]:
                reason = "**čeká na rozhodnutí** — viz README"
            out.append("| `%s` | `%s` | `%s` | %s | %s | %s |"
                       % (column["name"], column["legacy_type"], column["type"],
                          "ano" if column["nullable"] else "ne",
                          "`%s`" % column["collation"] if column["collation"] else "—",
                          reason or "—"))
        out.append("")
    return "\n".join(out) + "\n"


def md_readme(model, open_columns):
    counts = {}
    for table in model["tables"]:
        counts[table["verdict"]] = counts.get(table["verdict"], 0) + 1
    in_baseline = [t for t in model["tables"] if t["columns"]]
    columns = sum(len(t["columns"]) for t in in_baseline)

    out = ["# Zadání schématu pro baseline (F1.2, F1.3)", "",
           "**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` "
           "příkazem:", "", "```bash",
           "python3 docs/schema-baseline/introspect.py   # snímek staré databáze; "
           "ten v repu je z %s" % model["schema_version"],
           "python3 docs/schema-baseline/build.py        # zadání z pravidel",
           "```", "",
           "Co má baseline migrace (F2.2) postavit, sloupec po sloupci. Není "
           "to návrh: typy plynou z kapitoly 5.8 plánu, z preflightu nad kopií "
           "produkce (2026-10-03) a z naměřených dat ve snímku. Každý řádek "
           "proto nese **zdroj**; co ho nemá, je dole mezi otevřenými "
           "otázkami, ne v tabulce.", "",
           "Baseline je **zdroj pravdy pro převod**: cílové schéma vzniká jen "
           "z migrací, převod do něj data jen nahrává (5.8). Tabulky a sloupce "
           "se nepřejmenovávají; výjimkou je členství, které z člena přešlo "
           "na jeho vztah k provozovateli (F4.19, `SplitMembers`).", "",
           "Vychází ze snímku schématu `%s`. " % model["schema_version"] + rules.LOCK_NOTE, "",
           "## Souhrn", "",
           "| verdikt | tabulek |", "| --- | ---: |"]
    for verdict in (rules.PORT, rules.CONVERT, rules.FRAMEWORK, rules.DROP, rules.OPEN):
        if verdict in counts:
            out.append("| **%s** | %d |" % (verdict, counts[verdict]))
    out += ["",
            "Do baseline jde **%d tabulek a %d sloupců**." % (len(in_baseline), columns),
            "Rozpad: [tabulky](tables.md) · [sloupce](columns.md). "
            "Strojově čitelná podoba je v `schema-baseline.json`, snímek staré "
            "databáze v `legacy-schema.json`.", "",
            "## Co se narovnává", "",
            "| dnes | nově | sloupců |", "| --- | --- | ---: |"]

    changes = {}
    for table in in_baseline:
        for column in table["columns"]:
            legacy = column["legacy_type"].split("(")[0]
            new = column["type"].split("(")[0]
            if legacy != new:
                changes[(legacy, new)] = changes.get((legacy, new), 0) + 1
    for (legacy, new), count in sorted(changes.items(), key=lambda x: -x[1]):
        out.append("| `%s` | `%s` | %d |" % (legacy, new, count))

    renullable = [(t["name"], c["name"], c["null_reason"])
                  for t in in_baseline for c in t["columns"] if c["null_reason"]]
    out += ["", "## Sloupce, které musí začít připouštět NULL", "",
            "Dnes jsou `NOT NULL` a drží `0000-00-00`, které v Postgresu "
            "neexistuje. Baseline je musí mít nullable, jinak se převod "
            "zastaví na datech, která preflight označil za deterministicky "
            "převeditelná.", "",
            "| sloupec | proč |", "| --- | --- |"]
    for table_name, column_name, reason in renullable:
        out.append("| `%s.%s` | %s |" % (table_name, column_name, reason))
    if not renullable:
        out.append("| — | žádný |")

    declared = sum(len(t["foreign_keys"]) for t in in_baseline)
    missing = missing_foreign_keys(model)
    known = [m for m in missing if m[2] and not m[3]]
    unknown = [m for m in missing if not m[2]]
    dropped = [m for m in missing if m[3]]
    out += ["", "## Cizí klíče", "",
            "Deklarovaných je dnes **%d** na tabulkách, které jdou do "
            "baseline, takže D6 je krátký seznam, ne celé schéma. Doplnit "
            "zbývá **%d** vazeb: u %d se cíl odvodí ze jména a %d míří na "
            "tabulku, která zaniká.%s Polymorfní vazby cizí klíč mít "
            "nemohou a sloupce, které na `_id` jen končí, mezi nimi nejsou."
            % (declared, len(missing), len(known), len(dropped),
               (" U %d se cíl ze jména odvodit nedá — ty patří do ručně "
                "sestavené mapy, kterou si vyžádal preflight."
                % len(unknown)) if unknown else ""), "",
            "Zavedení klíče se zastaví na osiřelých řádcích; to neřeší "
            "baseline, ale převod — viz Nálezy.", "",
            "| sloupec | cíl |", "| --- | --- |"]
    for table_name, column_name, target, gone in missing:
        if target is None:
            cell = "**neurčeno**"
        elif gone:
            cell = "`%s` — **zaniká**" % target
        else:
            cell = "`%s`" % target
        out.append("| `%s.%s` | %s |" % (table_name, column_name, cell))
    out += ["", "Polymorfní vazby cizí klíč mít nemohou — v Eloquentu je to "
            "`morphTo()`:", ""]
    for (table_name, column_name), (note, source) in sorted(rules.POLYMORPHIC.items()):
        out.append("- `%s.%s` — %s (%s)" % (table_name, column_name, note, source))

    dangling = dangling_foreign_keys(model)
    out += ["", "### Vazby na tabulky, které zanikají", "",
            "Tyhle klíče jsou dnes deklarované a jejich cíl v novém schématu "
            "nevzniká. Baseline je buď nesmí převzít, nebo musí sloupec mířit "
            "jinam — u oprávnění na role spatie (F2b.4). %s."
            % links_in_czech(len(dangling)), "",
            "| sloupec | míří na | co se s cílem děje |", "| --- | --- | --- |"]
    for table_name, column_name, target, verdict in dangling:
        out.append("| `%s.%s` | `%s` | **%s** |"
                   % (table_name, column_name, target, verdict))
    if not dangling:
        out.append("| — | — | žádná |")

    out += ["", "### Klíče, které míří jinam, než říká sloupec", "",
            "Jméno sloupce nese jednu tabulku, deklarovaný klíč ukazuje na "
            "druhou. Baseline ho přesměruje tam, kam patří podle toho, jak "
            "sloupec používá aplikace.", "",
            "| sloupec | míří v baseline na | proč |", "| --- | --- | --- |"]
    for (table_name, column_name), (target, reason) in sorted(rules.RETARGETED.items()):
        out.append("| `%s.%s` | `%s` | %s |"
                   % (table_name, column_name, target, reason))
    if not rules.RETARGETED:
        out.append("| — | — | žádný |")

    at_limit = []
    for table in in_baseline:
        for column in table["columns"]:
            limit = column.get("legacy_length")
            used = column.get("used_length")
            if limit and used and used >= limit:
                at_limit.append((table["name"], column["name"],
                                 column["legacy_type"], used, table["rows"]))
    out += ["", "## Sloupce, kde data narážejí na deklarovanou délku", "",
            "Nejdelší uložená hodnota je přesně tak dlouhá, kolik sloupec "
            "dovolí — tam, kde šířka není daná formátem, stará verze mlčky "
            "zkracuje. U `country_iso`, `api_accounts.token` nebo MAC adresy "
            "je to tvar hodnoty, ne zkrácení; zajímavé jsou volné texty.", "",
            "Jedno z toho Postgres vyřeší sám: `text` v něm strop nemá, "
            "zatímco MySQL `TEXT` končí na 65 535 znacích, do kterých dnes "
            "`email_queues.body` naráží ve 2,65 mil. řádků. Uříznutý obsah se "
            "tím ale nevrátí.", "",
            "| sloupec | dnes | nejdelší hodnota | řádků |",
            "| --- | --- | ---: | ---: |"]
    for table_name, column_name, legacy, used, rows in sorted(at_limit, key=lambda x: -x[4]):
        out.append("| `%s.%s` | `%s` | %d | %d |"
                   % (table_name, column_name, legacy, used, rows))

    out += ["", "## Řazení a porovnávání textu (F1.3)", "",
            rules.SORTING_REASON + ".", "",
            "**Porovnání bez ohledu na velikost písmen** (`citext`): " +
            ", ".join("`%s.%s`" % c for c in rules.CITEXT) + ". " +
            "Preflight ověřil, že sloučení velkých a malých písmen nezpůsobí "
            "kolizi.", "",
            "**Řazení jako jména** (kolace `%s`): " % rules.ICU_COLLATION +
            ", ".join("`%s.%s`" % c for c in rules.SORTED_AS_NAMES) + ".", "",
            "Zdroj: " + rules.SORTING_SOURCE + ".", "",
            "## Co baseline doplňuje", "",
            "### Primární klíče", "",
            "Šest tabulek dnes PK nemá. Měřeno na snímku: žádná z kombinací "
            "nemá duplikát, takže klíč jde postavit z existujících sloupců a "
            "nový `id` se nikam nepřidává. Zdroj: %s." % rules.PRIMARY_KEYS_SOURCE,
            "", "| tabulka | klíč | ověřeno |", "| --- | --- | --- |"]
    for name in sorted(rules.PRIMARY_KEYS):
        columns, evidence = rules.PRIMARY_KEYS[name]
        out.append("| `%s` | %s | %s |"
                   % (name, ", ".join("`%s`" % c for c in columns), evidence))

    out += ["", "### Unikátní indexy", "",
            "| sloupec | proč | zdroj |", "| --- | --- | --- |"]
    for (table_name, column_name), (reason, source) in sorted(rules.UNIQUE_INDEXES.items()):
        out.append("| `%s.%s` | %s | %s |" % (table_name, column_name, reason, source))

    out += ["", "### Obyčejné indexy", "",
            "Co stará verze nemá a baseline přidává, a co naopak ruší.", "",
            "| sloupec | je, nebo není | proč | zdroj |", "| --- | --- | --- | --- |"]
    for (table_name, column_name), (reason, source) in sorted(rules.ADDED_INDEXES.items()):
        out.append("| `%s.%s` | přidán | %s | %s |" % (table_name, column_name, reason, source))
    for (table_name, column_name), (reason, source) in sorted(rules.DROPPED_INDEXES.items()):
        out.append("| `%s.%s` | zrušen | %s | %s |" % (table_name, column_name, reason, source))

    out += ["", "### Sloupce, které v baseline nevznikají", "",
            "Tabulka se portuje, sloupec ne. Není to přejmenování — obsah "
            "přechází jinam a dva zdroje pravdy o téže hodnotě nevznikají. "
            "Zdroj: %s." % rules.DROPPED_COLUMNS_SOURCE, "",
            "| sloupec | kam se poděl |", "| --- | --- |"]
    for (table_name, column_name), reason in sorted(rules.DROPPED_COLUMNS.items()):
        out.append("| `%s.%s` | %s |" % (table_name, column_name, reason))

    out += ["", "### Údržba místo partitioningu", ""]
    for name in sorted(rules.RETENTION):
        target, reason, source = rules.RETENTION[name]
        out.append("**`%s`** — %s.\n\n%s (%s)." % (name, target, reason, source))
        out.append("")

    out += ["## Měkké mazání", "",
            "Stará verze maže natvrdo a cestu zpátky nemá: `logs` smazání "
            "zaznamená (`action = 2`), ale obsah řádku v `values` neukládá a "
            "log drží 31 dní. `deleted_at` proto dostávají rodiče, jejichž "
            "smazání kaskáduje dál. Zdroj: %s." % rules.SOFT_DELETES_SOURCE, "",
            "| tabulka | proč |", "| --- | --- |"]
    for name in sorted(rules.SOFT_DELETES):
        out.append("| `%s` | %s |" % (name, rules.SOFT_DELETES[name]))

    out += ["", "Kde se naopak **nedělá**, aby se to nerozhodovalo znovu:", "",
            "| tabulka | proč ne |", "| --- | --- |"]
    for name in sorted(rules.NO_SOFT_DELETES):
        out.append("| `%s` | %s |" % (name, rules.NO_SOFT_DELETES[name]))

    out += ["", "Unikátní indexy zůstávají plné (`users.login`, "
            "`members.sequence_number`): login se nemá recyklovat a číslo "
            "člena je historický údaj. Měkce smazaný řádek si hodnotu drží. "
            "Ostatní jedinečné hodnoty archivovaných modelů hlídá částečný "
            "index (`docs/deleting.md`); `files.path` jedinečný není od "
            "migrace `2026_10_27_110000`.", "",
            "## Nálezy", "",
            "Nejsou to rozhodnutí o schématu, ale je potřeba o nich vědět.", ""]
    for title, explanation in rules.NOTES:
        out.append("**%s** — %s" % (title, explanation))
        out.append("")

    out += ["## Čeká na rozhodnutí", ""]
    open_tables = [t for t in model["tables"] if t["verdict"] == rules.OPEN]
    if not (open_tables or rules.OPEN_COLUMNS or rules.OPEN_STRUCTURE or open_columns):
        out += ["Nic — každá tabulka má verdikt a každý sloupec cílový typ se "
                "zdrojem.", ""]
        return "\n".join(out) + "\n"

    out += ["Plán tohle nepokrývá a je to volba, ne fakt. Každá položka "
            "zastaví baseline na konkrétním sloupci nebo tabulce, takže je "
            "levnější ji zavřít teď než uprostřed migrace.", ""]
    if open_tables:
        out += ["### Tabulky bez verdiktu", "",
                "| tabulka | řádků |", "| --- | ---: |"]
        for table in open_tables:
            out.append("| `%s` | %d |" % (table["name"], table["rows"]))
        out.append("")

    for columns, question, explanation in rules.OPEN_COLUMNS:
        out += ["**%s** — %s" % (question, explanation), "",
                "Týká se: " + ", ".join("`%s`" % c for c in columns) + ".", ""]

    for question, explanation in rules.OPEN_STRUCTURE:
        out += ["**%s** — %s" % (question, explanation), ""]

    if open_columns:
        out += ["### Sloupce, které nepokrývá žádné pravidlo", "",
                "Generátor je nechal na výchozím typu a označil v "
                "[columns.md](columns.md):", "",
                ", ".join("`%s`" % c for c in sorted(set(open_columns))), ""]

    return "\n".join(out) + "\n"


def main():
    model, open_columns = build()
    outputs = {
        "schema-baseline.json": json.dumps(model, ensure_ascii=False, indent=1) + "\n",
        "tables.md": md_tables(model),
        "columns.md": md_columns(model),
        "README.md": md_readme(model, open_columns),
    }
    for name, content in outputs.items():
        with open(os.path.join(HERE, name), "w", encoding="utf-8") as fh:
            fh.write(content)

    in_baseline = [t for t in model["tables"] if t["columns"]]
    print("docs/schema-baseline: %d tabulek do baseline, %d sloupců, "
          "%d tabulek bez verdiktu, %d sloupců bez pravidla"
          % (len(in_baseline), sum(len(t["columns"]) for t in in_baseline),
             sum(1 for t in model["tables"] if t["verdict"] == rules.OPEN),
             len(set(open_columns))))


if __name__ == "__main__":
    main()
