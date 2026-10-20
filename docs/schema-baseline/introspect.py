# -*- coding: utf-8 -*-
"""Snímek staré databáze (F1.2) — jen fakta, žádná rozhodnutí.

    python3 docs/schema-baseline/introspect.py

Čte běžící starou instalaci přes klienta v jejím kontejneru a zapisuje
`legacy-schema.json`. Rozhodnutí o cílových typech staví na tomhle snímku
`build.py`, aby se dal generovat i bez přístupu ke kopii produkce.

Kromě struktury sbírá i to, co o typu nerozhodne `information_schema`:
rozsah hodnot v `tinyint` (0/1 je `boolean`, stavy jsou `smallint`),
skutečně využitou délku textů, prázdné řetězce, nulová data a počet
odlišných hodnot u sloupců, které vypadají na výčet.

Připojení se bere z prostředí: FN_DB_CONTAINER, FN_DB_NAME, FN_DB_USER,
FN_DB_PASSWORD.
"""
import json
import os
import subprocess
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, "legacy-schema.json")

CONTAINER = os.environ.get("FN_DB_CONTAINER", "freenetis-db-1")
DATABASE = os.environ.get("FN_DB_NAME", "freenetis")
USER = os.environ.get("FN_DB_USER", "freenetis")
PASSWORD = os.environ.get("FN_DB_PASSWORD", "freenetis")

DISTINCT_ROW_LIMIT = 1_000_000
ENUM_CANDIDATES = ("tinyint", "smallint", "enum", "set", "char", "varchar")
AGGREGATES_PER_QUERY = 50


NULL = "\x01"


def select(expressions, rest):
    """SELECT, ve kterém je NULL k rozeznání od řetězce "NULL".

    Klient MariaDB 10.1 tiskne obojí stejně, takže se každý výraz obalí
    sentinelem, který se v datech vyskytnout nemůže.
    """
    wrapped = ", ".join("IFNULL(CAST(%s AS CHAR), CHAR(1))" % e for e in expressions)
    return "SELECT %s %s" % (wrapped, rest)


def query(sql):
    """Vrátí seznam řádků jako seznamy řetězců; sentinel se mění na None."""
    proc = subprocess.run(
        ["docker", "exec", "-i", CONTAINER, "mysql",
         "-u" + USER, "-p" + PASSWORD, DATABASE,
         "--batch", "--skip-column-names", "-e", sql],
        capture_output=True,
    )
    if proc.returncode != 0:
        err = proc.stderr.decode("utf-8", "replace")
        raise SystemExit("dotaz selhal:\n%s\n%s" % (sql[:400], err))
    out = proc.stdout.decode("utf-8", "replace")
    rows = []
    for line in out.split("\n"):
        if line == "":
            continue
        rows.append([None if cell in (NULL, "\\N") else unescape(cell)
                     for cell in line.split("\t")])
    return rows


def unescape(cell):
    return cell.replace("\\t", "\t").replace("\\n", "\n").replace("\\\\", "\\")


def tables():
    rows = query(select(
        ["table_name", "table_type", "engine", "table_collation",
         "table_rows", "table_comment"],
        """FROM information_schema.tables
           WHERE table_schema = DATABASE()
           ORDER BY table_name"""))
    out = {}
    for name, kind, engine, collation, approx_rows, comment in rows:
        out[name] = {
            "name": name,
            "is_view": kind == "VIEW",
            "engine": engine,
            "collation": collation,
            "approx_rows": int(approx_rows) if approx_rows is not None else None,
            "comment": comment or "",
            "columns": [],
            "indexes": [],
            "foreign_keys": [],
        }
    return out


def columns(schema):
    rows = query(select(
        ["table_name", "ordinal_position", "column_name", "column_type",
         "data_type", "is_nullable", "column_default", "extra",
         "character_maximum_length", "numeric_precision", "numeric_scale",
         "character_set_name", "collation_name", "column_comment"],
        """FROM information_schema.columns
           WHERE table_schema = DATABASE()
           ORDER BY table_name, ordinal_position"""))
    for r in rows:
        table = schema.get(r[0])
        if table is None:
            continue
        table["columns"].append({
            "position": int(r[1]),
            "name": r[2],
            "column_type": r[3],
            "data_type": r[4],
            "nullable": r[5] == "YES",
            "default": r[6],
            "extra": r[7] or "",
            "char_length": int(r[8]) if r[8] is not None else None,
            "precision": int(r[9]) if r[9] is not None else None,
            "scale": int(r[10]) if r[10] is not None else None,
            "charset": r[11],
            "collation": r[12],
            "comment": r[13] or "",
        })


def indexes(schema):
    rows = query(select(
        ["table_name", "index_name", "non_unique", "seq_in_index",
         "column_name", "index_type"],
        """FROM information_schema.statistics
           WHERE table_schema = DATABASE()
           ORDER BY table_name, index_name, seq_in_index"""))
    current = {}
    for table_name, index_name, non_unique, seq, column, index_type in rows:
        table = schema.get(table_name)
        if table is None:
            continue
        key = (table_name, index_name)
        if key not in current:
            current[key] = {
                "name": index_name,
                "unique": non_unique == "0",
                "primary": index_name == "PRIMARY",
                "type": index_type,
                "columns": [],
            }
            table["indexes"].append(current[key])
        current[key]["columns"].append(column)


def foreign_keys(schema):
    rows = query(select(
        ["k.table_name", "k.constraint_name", "k.column_name",
         "k.referenced_table_name", "k.referenced_column_name",
         "r.delete_rule", "r.update_rule"],
        """FROM information_schema.key_column_usage k
           JOIN information_schema.referential_constraints r
             ON r.constraint_schema = k.constraint_schema
            AND r.constraint_name = k.constraint_name
           WHERE k.table_schema = DATABASE()
             AND k.referenced_table_name IS NOT NULL
           ORDER BY k.table_name, k.constraint_name, k.ordinal_position"""))
    for table_name, name, column, ref_table, ref_column, on_delete, on_update in rows:
        table = schema.get(table_name)
        if table is None:
            continue
        table["foreign_keys"].append({
            "name": name,
            "column": column,
            "references": {"table": ref_table, "column": ref_column},
            "on_delete": on_delete,
            "on_update": on_update,
        })


def probe_expressions(table):
    """Agregace, které se počítají jedním průchodem tabulkou."""
    small = (table["approx_rows"] or 0) < DISTINCT_ROW_LIMIT
    out = []
    for column in table["columns"]:
        name = column["name"]
        quoted = "`%s`" % name
        kind = column["data_type"]
        out.append((name, "nulls", "SUM(CASE WHEN %s IS NULL THEN 1 ELSE 0 END)" % quoted))
        if kind in ("tinyint", "smallint", "mediumint", "int", "bigint",
                    "decimal", "float", "double", "year"):
            out.append((name, "min", "MIN(%s)" % quoted))
            out.append((name, "max", "MAX(%s)" % quoted))
        if kind in ("char", "varchar", "text", "tinytext", "mediumtext", "longtext"):
            out.append((name, "max_length", "MAX(CHAR_LENGTH(%s))" % quoted))
            out.append((name, "empty", "SUM(CASE WHEN %s = '' THEN 1 ELSE 0 END)" % quoted))
        if kind in ("date", "datetime", "timestamp"):
            out.append((name, "zero_dates",
                        "SUM(CASE WHEN CAST(%s AS CHAR) LIKE '0000-00-00%%' THEN 1 ELSE 0 END)" % quoted))
        if small and kind in ENUM_CANDIDATES:
            out.append((name, "distinct", "COUNT(DISTINCT %s)" % quoted))
    return out


def probe(table):
    exact = query(select(["COUNT(*)"], "FROM `%s`" % table["name"]))[0][0]
    table["rows"] = int(exact)
    results = {}
    if table["rows"] == 0:
        return results
    pending = probe_expressions(table)
    for start in range(0, len(pending), AGGREGATES_PER_QUERY):
        chunk = pending[start:start + AGGREGATES_PER_QUERY]
        row = query(select([e for _, _, e in chunk],
                            "FROM `%s`" % table["name"]))[0]
        for (column, key, _), value in zip(chunk, row):
            results.setdefault(column, {})[key] = value
    return results


def main():
    schema = tables()
    columns(schema)
    indexes(schema)
    foreign_keys(schema)

    base_tables = [t for t in schema.values() if not t["is_view"]]
    for index, table in enumerate(sorted(base_tables, key=lambda t: t["name"]), 1):
        sys.stderr.write("\r[%d/%d] %-40s" % (index, len(base_tables), table["name"]))
        sys.stderr.flush()
        probes = probe(table)
        for column in table["columns"]:
            column["probe"] = probes.get(column["name"], {})
    sys.stderr.write("\r%-55s\n" % "")

    for table in schema.values():
        if table["is_view"]:
            table["rows"] = None

    version = query(select(["value"],
                            "FROM config WHERE name = 'db_schema_version'"))
    payload = {
        "schema_version": version[0][0] if version else None,
        "server": query(select(["VERSION()"], ""))[0][0],
        "tables": [schema[name] for name in sorted(schema)],
    }
    with open(OUT, "w", encoding="utf-8") as fh:
        json.dump(payload, fh, ensure_ascii=False, indent=1, sort_keys=False)
        fh.write("\n")

    views = sum(1 for t in payload["tables"] if t["is_view"])
    print("%s: %d tabulek, %d pohledů, %d sloupců, schéma %s"
          % (os.path.relpath(OUT, os.path.join(HERE, "..", "..")),
             len(payload["tables"]) - views, views,
             sum(len(t["columns"]) for t in payload["tables"]),
             payload["schema_version"]))


if __name__ == "__main__":
    main()
