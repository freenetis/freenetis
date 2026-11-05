# -*- coding: utf-8 -*-
"""Sestaví audit mrtvého kódu (F0.2): verdikt na každý soubor staré verze.

    python3 docs/legacy-audit/audit.py

Čte pravidla z rules.py, strom `application/`, a pokud existuje, i měření
pokrytí z `frontend/scripts/coverage/measure.py`. Zapisuje markdown vedle
sebe a `audit.json` pro další zpracování.
"""
import collections, importlib.util, json, os, subprocess, sys

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, "..", ".."))

spec = importlib.util.spec_from_file_location("rules", os.path.join(HERE, "rules.py"))
rules = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rules)

PER_FILE = ["controllers", "controllers/api_endpoints", "models", "libraries", "helpers", "services"]
SUMMARISED = ["views", "vendors", "i18n", "config", "hooks"]
ORDER = [rules.OPEN, rules.COND, rules.REWRITE, rules.DROP, rules.GONE, rules.PORT]


def lines(path):
    with open(path, "rb") as fh:
        return sum(1 for _ in fh)


def area_of(path):
    rel = os.path.relpath(path, os.path.join(ROOT, "application"))
    parts = rel.split(os.sep)
    if len(parts) == 1:
        return "core"
    if parts[0] == "controllers" and len(parts) > 2:
        return "controllers/api_endpoints" if parts[1] == "api_endpoints" else "controllers"
    return parts[0]


def verdict_for(area, name, rel):
    for r_area, pattern, verdict, reason, source in rules.RULES:
        if r_area != area:
            continue
        if pattern == "*" or name == pattern:
            return verdict, reason, source
        if pattern.endswith("/") and (rel.startswith(pattern) or name == pattern.rstrip("/")):
            return verdict, reason, source
        if not pattern.endswith(".php") and not pattern.endswith("/") and name.startswith(pattern):
            return verdict, reason, source
    return rules.AREA_DEFAULTS.get(area, (rules.OPEN, "nezařazeno", "-"))


def coverage():
    out = os.path.join(HERE, ".coverage.json")
    script = os.path.join(ROOT, "frontend", "scripts", "coverage", "measure.py")
    if not os.path.exists(script):
        return {}
    try:
        subprocess.run([sys.executable, "-I", script, out], cwd=ROOT, check=True,
                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        data = json.load(open(out, encoding="utf-8"))
    except Exception:
        return {}
    finally:
        if os.path.exists(out):
            os.remove(out)
    labels = {"done": "hotovo", "gen_ok": "genericky OK",
              "gen_insufficient": "nedostatečné", "missing": "chybí"}
    per = collections.defaultdict(collections.Counter)
    for row in data:
        name = row.get("controller")
        if name:
            v = row.get("verdict", "?")
            per[name][labels.get(v, v)] += 1
    return per


def collapse(files, area):
    """Balík nebo složka se stejným verdiktem je jeden řádek, ne sto."""
    groups = collections.OrderedDict()
    for f in files:
        if f["area"] != area:
            continue
        top = f["path"].split("/")[2] if len(f["path"].split("/")) > 3 else f["name"]
        g = groups.setdefault(top, dict(f, name=top + "/", lines=0, files=0,
                                        path="application/%s/%s/" % (area, top)))
        g["lines"] += f["lines"]
        g["files"] = g.get("files", 0) + 1
    return list(groups.values())


def collect():
    files = []
    base = os.path.join(ROOT, "application")
    for dirpath, dirnames, filenames in os.walk(base):
        if "vendors/vendor" in dirpath.replace(os.sep, "/"):
            dirnames[:] = []
            continue
        for fn in sorted(filenames):
            if not fn.endswith((".php", ".html")):
                continue
            full = os.path.join(dirpath, fn)
            rel_area = os.path.relpath(full, base)
            area = area_of(full)
            inner = os.path.relpath(full, os.path.join(base, area.split("/")[0]))
            v, reason, source = verdict_for(area, fn, inner.replace(os.sep, "/"))
            files.append({
                "path": os.path.relpath(full, ROOT).replace(os.sep, "/"),
                "area": area, "name": fn, "lines": lines(full),
                "verdict": v, "reason": reason, "source": source,
            })
    return files


def table(rows, cov):
    head = "| soubor | řádků | verdikt | proč | zdroj |\n| --- | ---: | --- | --- | --- |\n"
    body = []
    for r in sorted(rows, key=lambda x: (ORDER.index(x["verdict"]), -x["lines"])):
        name = r["name"]
        actions = cov.get(name[:-4]) if cov else None
        extra = ""
        if actions:
            extra = " <br><sub>akce: " + ", ".join(f"{k} {v}" for k, v in sorted(actions.items())) + "</sub>"
        body.append(f"| `{name}`{extra} | {r['lines']} | **{r['verdict']}** | {r['reason']} | {r['source']} |")
    return head + "\n".join(body) + "\n"


def main():
    files = collect()
    cov = coverage()
    # Vendor balíky a views se posuzují jako celek - sto souborů jedné
    # knihovny je jedno rozhodnutí, ne sto.
    files = [f for f in files if f["area"] not in ("vendors", "views")] \
        + collapse(files, "vendors") + collapse(files, "views")

    by_area = collections.defaultdict(list)
    for f in files:
        by_area[f["area"]].append(f)

    for area in PER_FILE:
        rows = by_area.get(area, [])
        if not rows:
            continue
        slug = area.replace("/", "-")
        with open(os.path.join(HERE, f"{slug}.md"), "w", encoding="utf-8") as fh:
            fh.write(f"# {area}\n\n")
            fh.write(f"{len(rows)} souborů, {sum(r['lines'] for r in rows)} řádků. "
                     "Verdikty a jejich význam popisuje [README](README.md).\n\n")
            fh.write(table(rows, cov if area == "controllers" else None))

    counts = collections.Counter(f["verdict"] for f in files)
    line_counts = collections.Counter()
    for f in files:
        line_counts[f["verdict"]] += f["lines"]

    with open(os.path.join(HERE, "audit.json"), "w", encoding="utf-8") as fh:
        json.dump({"files": files, "summary": dict(counts)}, fh, ensure_ascii=False, indent=2)
        fh.write("\n")

    summary = "| verdikt | souborů | řádků |\n| --- | ---: | ---: |\n"
    for v in ORDER:
        if counts[v]:
            summary += f"| **{v}** | {counts[v]} | {line_counts[v]} |\n"

    open_rows = [f for f in files if f["verdict"] == rules.OPEN]
    summarised = ""
    for area in SUMMARISED:
        for r in sorted(by_area.get(area, []), key=lambda x: -x["lines"]):
            label = r["path"] if r["path"].endswith("/") else f"application/{area}/"
            count = r.get("files", 1)
            summarised += (f"| `{label}` | {count} | {r['lines']} "
                           f"| **{r['verdict']}** | {r['reason']} |\n")

    if open_rows:
        openlist = "| soubor | řádků | co je potřeba rozhodnout |\n| --- | ---: | --- |\n"
        for r in sorted(open_rows, key=lambda x: -x["lines"]):
            openlist += f"| `{r['path']}` | {r['lines']} | {r['reason']} |\n"
    else:
        openlist = "Nic — každý soubor má verdikt se zdrojem.\n"

    with open(os.path.join(HERE, "README.md"), "w", encoding="utf-8") as fh:
        fh.write(README % (summary, openlist, summarised))

    print(summary)
    print("čeká na rozhodnutí:", len(open_rows))
    return summary, summarised, open_rows, files


README = """# Audit staré verze (F0.2)

**Generovaný soubor — needitovat ručně.** Vzniká z `rules.py` příkazem:

```bash
python3 docs/legacy-audit/audit.py
```

Verdikt na každý soubor staré verze. Není to návrh, co zahodit: rozhodnutí
padla v kapitole 8 plánu přepisu (2026-09-30 a 2026-10-02) a tenhle audit je
jen promítá na strom souborů, aby bylo vidět, čeho se týkají a co zbylo
nepokryté. Každý řádek proto nese **zdroj** — kapitolu, kde se to rozhodlo.
Verdikt bez zdroje je domněnka.

**Nic se tím nemaže ani neoznačuje.** Odstranění nastane tím, že se soubor
neportuje; stará verze zůstává beze změny, dokud běží.

| verdikt | co znamená |
| --- | --- |
| **port** | portuje se do nové verze |
| **podmíněně** | portuje se, ale s podmínkou, kterou musí někdo posoudit |
| **přepsat** | nová implementace, ne port |
| **zahodit** | rozhodnuto, že se neportuje |
| **zaniká** | mizí samo přechodem na Laravel (framework, views, most na frontend) |
| **?** | kapitola 8 to nepokrývá |

## Souhrn

%s
Rozpad po oblastech: [controllers](controllers.md) ·
[controllers/api_endpoints](controllers-api_endpoints.md) ·
[models](models.md) · [libraries](libraries.md) · [helpers](helpers.md) ·
[services](services.md). Strojově čitelná podoba je v `audit.json`.

U controllerů nese každý řádek i **pokrytí akcí** z měření
`frontend/scripts/coverage/measure.py`, takže je vidět, kolik akcí daného
controlleru nový frontend obsluhuje.

## Čeká na rozhodnutí

Tohle kapitola 8 nepokrývá. Je to krátký seznam a stojí za to ho zavřít dřív,
než začne port — u každé položky jinak rozhodne ten, kdo ji bude zrovna psát.

%s
## Posuzováno jako celek

Balík nebo složka se stejným verdiktem je jedno rozhodnutí, ne sto.

| oblast | souborů | řádků | verdikt | proč |
| --- | ---: | ---: | --- | --- |
%s"""


if __name__ == "__main__":
    main()
