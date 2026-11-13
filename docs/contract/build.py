# -*- coding: utf-8 -*-
"""Katalog kontraktové vrstvy (F2.6).

    python3 docs/contract/build.py

Promítne rozhodnutí z `rules.py` na skutečnost ve čtyřech zdrojích:

* `application/helpers/callback.php` — jména, která stará verze zná,
* `callback::is_backend_callback()` — která z nich vykresluje server,
* volání `->callback('…')` v celé staré verzi — která se opravdu používají,
* `frontend/components/helpers/callbacks/index.ts` — která umí frontend.

Žádný sám nestačí: v helperu jsou čtyři funkce, které callbacky nejsou,
frontend zná tři jména navíc a 18 jmen z helperu žádný grid nepojmenuje.

Vedle dokumentace vzniká `app/Ui/Callbacks/CallbackName.php`, takže překlep
ve jménu callbacku spadne při statické analýze, ne v prohlížeči.
"""
import filecmp
import importlib.util
import json
import os
import re
import shutil

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, "..", ".."))
LEGACY = os.path.abspath(os.path.join(ROOT, "..", "Freenetis"))

# Frontend nové verze nemusí být v hlavním checkoutu: na `main` je produkce
# proti staré verzi, přepis se dělá na `develop-laravel` — klidně ve worktree
# vedle. `FREENETIS_FRONTEND` řekne kde.
FRONTEND = os.environ.get("FREENETIS_FRONTEND") or os.path.join(LEGACY, "frontend")

spec = importlib.util.spec_from_file_location("rules", os.path.join(HERE, "rules.py"))
rules = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rules)


def read(*parts):
    with open(os.path.join(LEGACY, *parts), encoding="utf-8", errors="replace") as handle:
        return handle.read()


def read_frontend(*parts):
    with open(os.path.join(FRONTEND, *parts), encoding="utf-8", errors="replace") as handle:
        return handle.read()


def legacy_names():
    return re.findall(r"public static function\s+(\w+)\s*\(", read("application", "helpers", "callback.php"))


def backend_rendered():
    source = read("application", "helpers", "callback.php")
    block = re.search(r"is_backend_callback.*?in_array\(\$callback,\s*array\s*\((.*?)\)\);", source, re.S)
    return re.findall(r"'([a-z0-9_]+)'", block.group(1))


def used_by_grids():
    """Jména, která nějaký grid staré verze opravdu pojmenuje."""
    names = set()
    for base, _, files in os.walk(os.path.join(LEGACY, "application")):
        for name in files:
            if not name.endswith(".php"):
                continue
            with open(os.path.join(base, name), encoding="utf-8", errors="replace") as handle:
                for found in re.findall(r"callback\(\s*'([a-zA-Z0-9_:]+)'", handle.read()):
                    names.add(found.replace("callback::", ""))
    return names


def frontend_names():
    source = read_frontend("components", "helpers", "callbacks", "index.ts")
    block = re.search(r"const callbacks\s*=\s*\{(.*?)\n\};", source, re.S)
    found = re.findall(r"^\s*([A-Za-z_][A-Za-z0-9_]*),\s*$", block.group(1), re.M)
    return [name for name in found if name != "setTranslator"]


def dropped_reason(name):
    for prefix, reason in rules.DROPPED_PREFIXES.items():
        if name.startswith(prefix):
            return reason
    return None


def classify(name, legacy, backend, used, frontend):
    if name in rules.HELPERS:
        return rules.NOT_A_CALLBACK, rules.HELPERS[name]
    if name in rules.FRONTEND_ONLY_HELPERS:
        return rules.NOT_A_CALLBACK, rules.FRONTEND_ONLY_HELPERS[name]
    reason = dropped_reason(name)
    if reason:
        return rules.DROPPED, reason
    if name in backend:
        return rules.BACKEND, "řádek sám o sobě na vykreslení nestačí"
    if name in frontend:
        return rules.FRONTEND, "frontend ho umí vykreslit"
    if name in legacy and name not in used:
        return rules.DROPPED, "žádný grid ho nepojmenuje a frontend ho nezná"
    return rules.MISSING, "grid ho pojmenuje, frontend ho nezná a server ho nevykresluje"


def catalogue():
    legacy = legacy_names()
    backend = backend_rendered()
    used = used_by_grids()
    frontend = frontend_names()

    rows = []
    for name in sorted(set(legacy) | set(frontend)):
        renders, reason = classify(name, legacy, backend, used, frontend)
        rows.append({
            "name": name,
            "renders": renders,
            "reason": reason,
            "in_legacy": name in legacy,
            "in_frontend": name in frontend,
            "used_by_grid": name in used,
        })
    return rows


def operators():
    rows = []
    for name, legacy_codes, meaning, arity in rules.OPERATORS:
        rows.append({
            "name": name,
            "legacy_codes": legacy_codes,
            "meaning": meaning,
            "values": arity,
            "types": sorted(t for t, ops in rules.TYPE_OPERATORS.items() if name in ops),
        })
    return rows


def enum_case(name):
    return "".join(part.capitalize() for part in name.split("_"))


def write_enum(rows):
    live = [row for row in rows if row["renders"] in (rules.BACKEND, rules.FRONTEND)]
    backend = [row for row in live if row["renders"] == rules.BACKEND]

    lines = [
        "<?php",
        "",
        "declare(strict_types=1);",
        "",
        "namespace App\\Ui\\Callbacks;",
        "",
        "/**",
        " * Jména callbacků, která smí grid pojmenovat.",
        " *",
        " * Generováno `python3 docs/contract/build.py` — needitovat ručně.",
        " * Katalog i důvody jsou v `docs/contract/callbacks.md`.",
        " */",
        "enum CallbackName: string",
        "{",
    ]
    for row in live:
        lines.append("    case %s = '%s';" % (enum_case(row["name"]), row["name"]))
    lines += [
        "",
        "    /**",
        "     * Vykresluje ho server, ne frontend.",
        "     *",
        "     * Buňka, na kterou řádek sám nestačí: potřebuje dotaz navíc,",
        "     * relaci nebo vlastní formulářový prvek. Odpověď takovou buňku",
        "     * nese už vykreslenou a pole má `applied_callback: true`.",
        "     */",
        "    public function rendersOnBackend(): bool",
        "    {",
        "        return in_array($this, [",
    ]
    for row in backend:
        lines.append("            self::%s," % enum_case(row["name"]))
    lines += [
        "        ], true);",
        "    }",
        "}",
        "",
    ]

    write_php("app/Ui/Callbacks/CallbackName.php", lines)

    return len(live), len(backend)


def write_filter_enums(ops):
    """Enum operátorů a typů sloupců — projekce téhož katalogu do PHP."""
    lines = [
        "<?php", "", "declare(strict_types=1);", "",
        "namespace App\\Ui\\Grid\\Filter;", "",
        "/**",
        " * Operátory filtru gridu.",
        " *",
        " * Generováno `python3 docs/contract/build.py` — needitovat ručně.",
        " * Převodní tabulka na číselník staré verze je v `docs/contract/filters.md`.",
        " */",
        "enum FilterOperator: string",
        "{",
    ]
    for op in ops:
        lines.append("    case %s = '%s';" % (enum_case(op["name"]), op["name"]))
    lines += [
        "",
        "    /** Kolik hodnot operátor bere; `null` znamená libovolně mnoho. */",
        "    public function values(): ?int",
        "    {",
        "        return match ($this) {",
    ]
    by_arity = {}
    for op in ops:
        by_arity.setdefault(op["values"], []).append(enum_case(op["name"]))
    for arity, names in sorted(by_arity.items(), key=lambda pair: str(pair[0])):
        lines.append("            %s => %s," % (
            ", ".join("self::" + name for name in names),
            "null" if arity == "n" else str(arity),
        ))
    lines += ["        };", "    }", "}", ""]

    write_php("app/Ui/Grid/Filter/FilterOperator.php", lines)

    types = sorted(rules.TYPE_OPERATORS.items())
    lines = [
        "<?php", "", "declare(strict_types=1);", "",
        "namespace App\\Ui\\Grid;", "",
        "use App\\Ui\\Grid\\Filter\\FilterOperator;", "",
        "/**",
        " * Čím je sloupec vyplněný, a tím pádem čím se dá filtrovat.",
        " *",
        " * Generováno `python3 docs/contract/build.py` — needitovat ručně.",
        " * Důvody u jednotlivých operátorů jsou v `docs/contract/filters.md`.",
        " */",
        "enum ColumnType: string",
        "{",
    ]
    for name, _ in types:
        lines.append("    case %s = '%s';" % (enum_case(name), name))
    lines += [
        "",
        "    /** @return list<FilterOperator> */",
        "    public function operators(): array",
        "    {",
        "        return match ($this) {",
    ]
    for name, allowed in types:
        lines.append("            self::%s => [%s]," % (
            enum_case(name),
            ", ".join("FilterOperator::%s" % enum_case(op) for op in allowed),
        ))
    lines += ["        };", "    }", "}", ""]

    write_php("app/Ui/Grid/ColumnType.php", lines)


def write_php(relative, lines):
    path = os.path.join(ROOT, *relative.split("/"))
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as handle:
        handle.write("\n".join(lines))


def table(header, aligns, rows):
    out = ["| " + " | ".join(header) + " |", "| " + " | ".join(aligns) + " |"]
    for row in rows:
        out.append("| " + " | ".join(row) + " |")
    return "\n".join(out)


def write_callbacks(rows):
    counts = {}
    for row in rows:
        counts[row["renders"]] = counts.get(row["renders"], 0) + 1

    body = [
        "# Katalog callbacků (F2.6)",
        "",
        "**Generovaný soubor — needitovat ručně.** Vzniká příkazem:",
        "",
        "```bash",
        "python3 docs/contract/build.py",
        "```",
        "",
        "Grid posílá callback jako **jméno**, které frontend rozřeší ve svém "
        "registru. Kontraktové schéma o něm ví jen to, že je to řetězec, takže "
        "překlep v něm projde až do prohlížeče. Katalog je proto PHP enum "
        "`app/Ui/Callbacks/CallbackName.php`.",
        "",
        "## Žádný zdroj nezná všechna jména",
        "",
        table(
            ["zdroj", "jmen"],
            ["---", "---:"],
            [
                [rules.LEGACY_HELPER, str(sum(1 for r in rows if r["in_legacy"]))],
                [rules.FRONTEND_REGISTRY, str(sum(1 for r in rows if r["in_frontend"]))],
                [rules.LEGACY_USAGE, str(sum(1 for r in rows if r["used_by_grid"]))],
                ["**dohromady**", "**%d**" % len(rows)],
            ],
        ),
        "",
        "Rozdíly nejsou nepřesnost zdrojů, ale odpovědi na různé otázky: "
        "helper říká, co se umí vykreslit, volání v controllerech, co se "
        "opravdu používá, a registr frontendu, co umí nakreslit prohlížeč.",
        "",
        "## Kdo buňku vykresluje",
        "",
        table(
            ["vykresluje", "jmen"],
            ["---", "---:"],
            [[key, str(counts.get(key, 0))] for key in
             (rules.FRONTEND, rules.BACKEND, rules.MISSING, rules.DROPPED,
              rules.NOT_A_CALLBACK)],
        ),
        "",
        "`" + rules.BACKEND + "` znamená, že řádek sám o sobě na vykreslení "
        "nestačí — buňka potřebuje dotaz navíc, relaci nebo vlastní "
        "formulářový prvek. Odpověď ji nese už vykreslenou a pole má "
        "`applied_callback: true` (" + rules.LEGACY_BACKEND + ").",
        "",
        "`" + rules.MISSING + "` je **nález, ne kategorie k portu**: grid "
        "takové jméno pojmenuje, ale " + rules.LEGACY_BACKEND + " ho mezi "
        "serverové neřadí a registr frontendu ho nezná. Buňka se ve staré "
        "verzi vykreslí syrová. Do enumu se nedostane — port toho gridu "
        "rozhodne, jestli callback vzniká na frontendu, nebo zmizí.",
        "",
        "## Katalog",
        "",
        table(
            ["jméno", "vykresluje", "stará verze", "používá grid", "frontend", "proč"],
            ["---", "---", ":---:", ":---:", ":---:", "---"],
            [[
                "`%s`" % row["name"],
                row["renders"],
                "✓" if row["in_legacy"] else "—",
                "✓" if row["used_by_grid"] else "—",
                "✓" if row["in_frontend"] else "—",
                row["reason"],
            ] for row in rows],
        ),
        "",
    ]
    with open(os.path.join(HERE, "callbacks.md"), "w", encoding="utf-8") as handle:
        handle.write("\n".join(body))


def write_filters(ops):
    body = [
        "# Filtr gridu (F2.6)",
        "",
        "**Generovaný soubor — needitovat ručně.** Vzniká příkazem:",
        "",
        "```bash",
        "python3 docs/contract/build.py",
        "```",
        "",
        "Nový model filtru je plochý seznam podmínek `{field, op, value}` "
        "s `match: all|any` (kapitola 5.2.4). Tentýž objekt chodí v URL "
        "(`g[<id>][filter]`), v uloženém pohledu i v exportu.",
        "",
        "Stará verze místo toho posílala **čtyři souběžná pole** (`on`, "
        "`types`, `opers`, `values`), kde operátor byl číslo. Převodní tabulka "
        "níž je proto zároveň zadáním pro `filter_queries` → `grid_views` "
        "(F2b.4).",
        "",
        "## Operátory",
        "",
        table(
            ["operátor", "co dělá", "hodnot", "kód staré verze", "typy"],
            ["---", "---", ":---:", ":---:", "---"],
            [[
                "`%s`" % op["name"],
                op["meaning"],
                str(op["values"]),
                ", ".join(str(code) for code in op["legacy_codes"]) or "—",
                ", ".join("`%s`" % t for t in op["types"]),
            ] for op in ops],
        ),
        "",
        "**Dvakrát `eq`** není nedopatření. Stará verze rozlišovala `LIKE "
        "'{v}'` (bez ohledu na velikost písmen, kód 3) a `= '{v}'` (kód 5), "
        "protože v MySQL o tom rozhodoval operátor. V Postgresu o tom "
        "rozhoduje typ sloupce — `citext` na identitě (kapitola 5.8) —, takže "
        "operátor zůstává jeden a obě čísla se převedou na `eq`.",
        "",
        "## Co smí který typ sloupce",
        "",
        "Uložený pohled se při načtení ověřuje proti téhle tabulce: neznámé "
        "pole nebo operátor, který typ nedovoluje, pohled **nezahodí "
        "potichu** — načte se jako neúplný.",
        "",
        table(
            ["typ", "operátory"],
            ["---", "---"],
            [[
                "`%s`" % name,
                ", ".join("`%s`" % op for op in ops_for),
            ] for name, ops_for in sorted(rules.TYPE_OPERATORS.items())],
        ),
        "",
        "## Co je proti staré verzi nové",
        "",
        table(
            ["typ", "operátor", "proč"],
            ["---", "---", "---"],
            [["`%s`" % t, "`%s`" % op, why]
             for (t, op), why in sorted(rules.NEW_FOR_TYPE.items())],
        ),
        "",
        "Nový typ sloupce: " + ", ".join(
            "`%s` — %s" % (name, why) for name, why in sorted(rules.NEW_TYPES.items())
        ) + ".",
        "",
    ]
    with open(os.path.join(HERE, "filters.md"), "w", encoding="utf-8") as handle:
        handle.write("\n".join(body))


def write_readme(rows, ops, live, backend, tokens):
    body = [
        "# Kontraktová vrstva (F2.6)",
        "",
        "**Generované soubory — needitovat ručně.** Vznikají příkazem:",
        "",
        "```bash",
        "python3 docs/contract/build.py",
        "```",
        "",
        "| soubor | co je uvnitř |",
        "| --- | --- |",
        "| [`callbacks.md`](callbacks.md) | %d jmen callbacků a kdo je vykresluje |" % len(rows),
        "| [`filters.md`](filters.md) | %d operátorů filtru a co smí který typ sloupce |" % len(ops),
        "| [`contract.json`](contract.json) | totéž strojově |",
        "| `app/Ui/Callbacks/CallbackName.php` | enum %d jmen, z toho %d vykresluje server |" % (live, backend),
        "| `app/Ui/Grid/Filter/FilterOperator.php` | enum %d operátorů |" % len(ops),
        "| `app/Ui/Grid/ColumnType.php` | typy sloupců a co smí který |",
        "| `tests/Contract/schema/` | kopie zmrazených schémat z frontendu |",
        "| `tests/Contract/frontend-rules.json` | %d pravidel validace, která prohlížeč opravdu ověří |" % len(tokens),
        "",
        "## Co tady není",
        "",
        "**Tvar odpovědí.** Ten je zmrazený ve frontendovém balíčku: zod "
        "schémata v `../Freenetis/frontend/contract/` a z nich vygenerovaná "
        "JSON Schema v `contract/schema/*.json`. Sem se jen **kopírují**, "
        "protože pipeline backendu frontendový repozitář nevidí; že se kopie "
        "od předlohy neliší, hlídá `ContractSchemaTest` všude, kde je "
        "předloha po ruce. Psát je znovu by znamenalo mít dvě pravdy.",
        "",
        "Tenhle katalog drží to, co ze schématu vyčíst nejde: schéma říká "
        "`callback: string`, ale ne která jména existují, a o operátorech "
        "filtru nemluví vůbec.",
        "",
    ]
    with open(os.path.join(HERE, "README.md"), "w", encoding="utf-8") as handle:
        handle.write("\n".join(body))


SCHEMA_SOURCE = ("contract", "schema")
SCHEMA_COPY = ("tests", "Contract", "schema")


def copy_schemas():
    """Zmrazená schémata z frontendu vedle testů, aby je měla i pipeline.

    Pipeline backendu frontendový repozitář nevidí, takže test by se v ní
    neměl čeho chytit. Kopie je proto commitnutá a `tests/Feature/Ui/
    ContractSchemaTest.php` hlídá, že se od předlohy neliší — stejným
    způsobem, jakým si frontend hlídá vygenerovaná schémata proti zodu.
    """
    source = os.path.join(FRONTEND, *SCHEMA_SOURCE)
    target = os.path.join(ROOT, *SCHEMA_COPY)
    os.makedirs(target, exist_ok=True)

    refuse_older_contract(source, target)

    copied, changed = 0, []
    for name in sorted(os.listdir(source)):
        if not name.endswith(".json"):
            continue
        src, dst = os.path.join(source, name), os.path.join(target, name)
        if not os.path.exists(dst) or not filecmp.cmp(src, dst, shallow=False):
            changed.append(name)
        shutil.copyfile(src, dst)
        copied += 1
    return copied, changed


def contract_version(directory):
    """Verze kontraktu, kterou schémata v adresáři nesou (`$id`)."""
    path = os.path.join(directory, "envelope.json")
    if not os.path.exists(path):
        return None
    with open(path, encoding="utf-8") as handle:
        found = re.search(r"/contract/([^/]+)/", json.load(handle).get("$id", ""))
    return found.group(1) if found else None


def refuse_older_contract(source, target):
    """Starší kontrakt kopii nepřepíše.

    Vedlejší checkout frontendu stojí na kterékoli větvi — na `main` je
    produkce proti staré verzi. Zkopírovat její schémata by kontrakt
    backendu tiše vrátilo o verze zpět a kontrola dvojice by pak pouštěla
    dál, co nefunguje.
    """
    new, old = contract_version(source), contract_version(target)
    if new is None or old is None:
        return

    def parts(version):
        return [int(piece) if piece.isdigit() else 0 for piece in version.split(".")]

    if parts(new) < parts(old):
        raise SystemExit(
            f"Předloha vedle nese kontrakt {new}, kopie {old}. Přepsat ji starší "
            f"verzí by kontrakt vrátilo zpět — ve frontendu si přepni na větev "
            f"s kontraktem {old} (přepis je na `develop-laravel`)."
        )


def frontend_rule_tokens():
    """Jména pravidel, která frontend opravdu umí ověřit.

    Token, který neumí, vypadá v odpovědi jako validace a nehlídá nic —
    proto se seznam bere z jeho registru, ne z plánu.
    """
    source = read_frontend("components", "_core", "shared", "forge", "validation", "rules.ts")
    block = re.search(r"VALID_PREDICATES.*?= \{\n(.*?)\n\};", source, re.S)
    predicates = re.findall(r"^\s*(\w+)\s*:", block.group(1), re.M)

    # Pravidla, která registr predikátů nenese, protože je `index.ts`
    # obsluhuje zvlášť — mají argumenty nebo se neptají hodnoty samotné.
    handled = ["required", "length", "allow", "size", "gps", "preg_regex", "matches"]

    return sorted(set(predicates) | set(handled))


def main():
    rows = catalogue()
    ops = operators()
    live, backend = write_enum(rows)
    write_filter_enums(ops)
    write_callbacks(rows)
    write_filters(ops)
    with open(os.path.join(HERE, "contract.json"), "w", encoding="utf-8") as handle:
        json.dump({
            "decided": rules.DECIDED,
            "plan": rules.PLAN,
            "callbacks": rows,
            "operators": ops,
            "type_operators": rules.TYPE_OPERATORS,
        }, handle, ensure_ascii=False, indent=2, sort_keys=False)
        handle.write("\n")
    tokens = frontend_rule_tokens()
    with open(os.path.join(ROOT, "tests", "Contract", "frontend-rules.json"), "w",
              encoding="utf-8") as handle:
        json.dump(tokens, handle, ensure_ascii=False, indent=2)
        handle.write("\n")

    copied, changed = copy_schemas()
    write_readme(rows, ops, live, backend, tokens)
    print("callbacků %d, z toho v enumu %d (%d na serveru); operátorů %d"
          % (len(rows), live, backend, len(ops)))
    print("pravidel, která frontend ověří: %d" % len(tokens))
    print("schémat zkopírováno %d%s"
          % (copied, ", změněno: " + ", ".join(changed) if changed else ""))


if __name__ == "__main__":
    main()
