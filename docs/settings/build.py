# -*- coding: utf-8 -*-
"""Katalog nastavení (F2.5).

    python3 docs/settings/build.py

Sestaví typovaný katalog ze tří zdrojů staré verze:

* formulář `controllers/settings.php` — čím se klíč vyplňuje (typ),
* `libraries/Settings.php` — výchozí hodnota,
* živá tabulka `config` — co má produkce doopravdy nastavené.

Žádný z nich nestačí sám: formulář nezná klíče, které se nenastavují
ručně, kód má výchozí hodnotu jen u třetiny a databáze neřekne, jestli
`'0'` je vypnuto, nebo nula.
"""
import importlib.util
import json
import os
import re
import subprocess

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, "..", ".."))
CATALOGUE = os.path.join(ROOT, "database", "seeders", "data", "settings.php")

spec = importlib.util.spec_from_file_location("rules", os.path.join(HERE, "rules.py"))
rules = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rules)

CONTAINER = os.environ.get("FN_DB_CONTAINER", "freenetis-db-1")


def live_keys():
    proc = subprocess.run(
        ["docker", "exec", "-i", CONTAINER, "mysql", "-ufreenetis", "-pfreenetis",
         "freenetis", "--batch", "--skip-column-names", "-e",
         "SELECT name FROM config ORDER BY name"],
        capture_output=True,
    )
    if proc.returncode != 0:
        raise SystemExit(proc.stderr.decode("utf-8", "replace"))
    return [line.strip() for line in proc.stdout.decode("utf-8", "replace").split("\n") if line.strip()]


def widgets():
    """Klíč → čím se ve formuláři vyplňuje."""
    source = open(os.path.join(ROOT, "application", "controllers", "settings.php"),
                  encoding="utf-8", errors="replace").read()
    found = {}
    for widget in ("checkbox", "dropdown", "textarea", "input"):
        for key in re.findall(r"->%s\('([a-zA-Z0-9_]+)(?:\[\])?'\)" % widget, source):
            found.setdefault(key, widget)
    return found


def defaults():
    """Klíč → výchozí hodnota deklarovaná v kódu."""
    source = open(os.path.join(ROOT, "application", "libraries", "Settings.php"),
                  encoding="utf-8", errors="replace").read()
    block = source.split("$default_values = array", 1)[1]
    block = block[:block.index("\n\t);")]
    found = {}
    for key, raw in re.findall(r"'([a-zA-Z0-9_]+)'\s*=>\s*(.+?),?\s*$", block, re.M):
        found[key] = raw.strip().rstrip(",")
    return found


def type_of(key, widget, default):
    """Typ klíče a odkud se ví."""
    if key in rules.PINNED_KEYS:
        return rules.PINNED_KEYS[key][0], rules.PINNED_DECIDED

    if key in rules.MODULE_SWITCHES:
        return rules.BOOL, rules.MODULE_SWITCHES_SOURCE

    if widget in rules.WIDGET_TYPES:
        return rules.WIDGET_TYPES[widget], rules.FORM

    if default is not None:
        if default in ("TRUE", "FALSE", "true", "false"):
            return rules.BOOL, rules.DEFAULTS
        if re.fullmatch(r"-?\d+", default):
            return rules.INT, rules.DEFAULTS
        return rules.STRING, rules.DEFAULTS

    if widget == "input":
        return rules.STRING, rules.FORM

    return rules.STRING, "výchozí odhad"


def php_default(kind, default):
    if default is None or default == "NULL":
        return {rules.BOOL: "false", rules.INT: "0", rules.STRING: "''"}[kind]
    if kind == rules.BOOL:
        return "true" if default in ("1", "TRUE", "true") else "false"
    if kind == rules.INT:
        return default if re.fullmatch(r"-?\d+", default) else "0"
    if default.startswith("'") or default.startswith('"'):
        return default
    return "'%s'" % default.replace("'", "\\'")


def main():
    live = live_keys()
    widget = widgets()
    default = defaults()

    pinned = {key: rule[1] for key, rule in rules.PINNED_KEYS.items()}

    keys = sorted(set(live) | set(default) | set(pinned))
    entries, dropped, guessed = [], [], []

    for key in keys:
        if rules.is_dropped(key):
            dropped.append(key)
            continue
        value = pinned.get(key, default.get(key))
        kind, source = type_of(key, widget.get(key), value)
        if source == "výchozí odhad":
            guessed.append(key)
        entries.append({
            "key": key,
            "type": kind,
            "default": php_default(kind, value),
            "secret": rules.is_secret(key),
            "source": source,
        })

    for key, (kind, value, _why, source) in sorted(rules.NEW_KEYS.items()):
        entries.append({
            "key": key,
            "type": kind,
            "default": value,
            "secret": rules.is_secret(key),
            "source": source,
        })
    entries.sort(key=lambda entry: entry["key"])

    with open(CATALOGUE, "w", encoding="utf-8") as fh:
        fh.write("<?php\n\ndeclare(strict_types=1);\n\n")
        fh.write("/*\n * A generated file - do not edit by hand.\n"
                 " * Written by `python3 docs/settings/build.py`.\n */\n\n")
        fh.write("return [\n")
        for entry in entries:
            fh.write("    '%s' => ['type' => '%s', 'default' => %s, 'secret' => %s],\n"
                     % (entry["key"], entry["type"], entry["default"],
                        "true" if entry["secret"] else "false"))
        fh.write("];\n")

    readme(entries, dropped, guessed, live, default, widget)
    print("katalog: %d klíčů | zahozeno: %d | typ odhadnutý: %d"
          % (len(entries), len(dropped), len(guessed)))


def readme(entries, dropped, guessed, live, default, widget):
    by_type = {}
    by_source = {}
    for entry in entries:
        by_type[entry["type"]] = by_type.get(entry["type"], 0) + 1
        by_source[entry["source"]] = by_source.get(entry["source"], 0) + 1
    secrets = [e["key"] for e in entries if e["secret"]]

    out = [
        "# Katalog nastavení (F2.5)", "",
        "**Generovaný soubor — needitovat ručně.** Vzniká příkazem:", "",
        "```bash", "python3 docs/settings/build.py", "```", "",
        "Stará verze drží nastavení v k/v tabulce `config`, kde je všechno "
        "text. Nová má typovanou třídu nad tabulkou (%s), takže každý klíč "
        "potřebuje typ, výchozí hodnotu a informaci, jestli je tajemství. "
        "Katalog je v `database/seeders/data/settings.php` — **%d klíčů**."
        % (rules.PLAN, len(entries)), "",
        "## Typ se nedá uhodnout z hodnoty", "",
        "`'0'` v k/v tabulce může být vypnutý přepínač i nula. Autoritou je "
        "proto **formulář nastavení**, který u každého klíče říká, čím se "
        "vyplňuje; kde klíč ve formuláři není, rozhoduje výchozí hodnota "
        "v kódu.", "",
        "| typ se ví z | klíčů |", "| --- | ---: |",
    ]
    for source, count in sorted(by_source.items(), key=lambda x: -x[1]):
        out.append("| %s | %d |" % (source, count))

    out += ["", "| typ | klíčů |", "| --- | ---: |"]
    for kind, count in sorted(by_type.items(), key=lambda x: -x[1]):
        out.append("| `%s` | %d |" % (kind, count))

    out += ["", "## Co o sobě zdroje nevědí", "",
            "| | klíčů |", "| --- | ---: |",
            "| v produkční `config` | %d |" % len(live),
            "| s výchozí hodnotou v kódu | %d |" % len(default),
            "| ve formuláři nastavení | %d |" % len(widget),
            "| v produkci, ale bez výchozí hodnoty v kódu | %d |"
            % len(set(live) - set(default)),
            "| v kódu, ale v produkci nenastavené | %d |"
            % len(set(default) - set(live)), "",
            "Kdyby katalog vycházel jen z `Settings.php`, chyběly by dvě "
            "třetiny klíčů, které produkce doopravdy používá.", ""]

    if guessed:
        out += ["### Klíče, u kterých typ nikdo neříká (%d)" % len(guessed), "",
                "Nejsou ve formuláři a nemají výchozí hodnotu v kódu — berou "
                "se jako `string`, dokud je někdo neportuje s doménou:", "",
                ", ".join("`%s`" % key for key in guessed), ""]

    out += ["## Připnuté klíče (%d)" % len(rules.PINNED_KEYS), "",
            "Klíče staré verze, které by zdroje výš neurčily nebo vynechaly; "
            "typ a výchozí hodnotu mají v `rules.py`. Zdroj: %s." % rules.PINNED_DECIDED, "",
            "| klíč | typ | co drží | kde ve staré verzi |", "| --- | --- | --- | --- |"]
    for key, (kind, _default, why, source) in sorted(rules.PINNED_KEYS.items()):
        out.append("| `%s` | `%s` | %s | %s |" % (key, kind, why, source))

    out += ["", "## Klíče, které stará verze nemá (%d)" % len(rules.NEW_KEYS), "",
            "| klíč | typ | proč | zdroj |", "| --- | --- | --- | --- |"]
    for key, (kind, _default, why, source) in sorted(rules.NEW_KEYS.items()):
        out.append("| `%s` | `%s` | %s | %s |" % (key, kind, why, source))

    out += ["", "## Tajemství (%d)" % len(secrets), "",
            "Ukládají se **zašifrovaně** a nesmí odejít v odpovědi. Stará "
            "verze je drží v otevřené podobě, což je samo o sobě nález:", "",
            ", ".join("`%s`" % key for key in secrets), "",
            "## Klíče, které se nepřevádějí (%d)" % len(dropped), "",
            "Patří modulům, které se ruší, nebo jsou provozním stavem, který "
            "si nová verze vede jinak. Zdroj: %s." % rules.DROPPED_SOURCE, "",
            ", ".join("`%s`" % key for key in sorted(dropped)), "",
            "Klíče, které by prefix zahodil, ale zůstat musí:", "",
            "| klíč | proč zůstává |", "| --- | --- |"]
    for key, why in sorted(rules.KEPT_DESPITE_PREFIX.items()):
        out.append("| `%s` | %s |" % (key, why))
    out.append("")

    with open(os.path.join(HERE, "README.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(out))


if __name__ == "__main__":
    main()
