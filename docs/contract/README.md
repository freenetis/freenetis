# Kontraktová vrstva (F2.6)

**Generované soubory — needitovat ručně.** Vznikají příkazem:

```bash
python3 docs/contract/build.py
```

| soubor | co je uvnitř |
| --- | --- |
| [`callbacks.md`](callbacks.md) | 168 jmen callbacků a kdo je vykresluje |
| [`filters.md`](filters.md) | 19 operátorů filtru a co smí který typ sloupce |
| [`contract.json`](contract.json) | totéž strojově |
| `app/Ui/Callbacks/CallbackName.php` | enum 137 jmen, z toho 13 vykresluje server |
| `app/Ui/Grid/Filter/FilterOperator.php` | enum 19 operátorů |
| `app/Ui/Grid/ColumnType.php` | typy sloupců a co smí který |
| `tests/Contract/schema/` | kopie zmrazených schémat z frontendu |
| `tests/Contract/frontend-rules.json` | 23 pravidel validace, která prohlížeč opravdu ověří |

## Co tady není

**Tvar odpovědí.** Ten je zmrazený ve frontendovém balíčku: zod schémata v `../Freenetis/frontend/contract/` a z nich vygenerovaná JSON Schema v `contract/schema/*.json`. Sem se jen **kopírují**, protože pipeline backendu frontendový repozitář nevidí; že se kopie od předlohy neliší, hlídá `ContractSchemaTest` všude, kde je předloha po ruce. Psát je znovu by znamenalo mít dvě pravdy.

Tenhle katalog drží to, co ze schématu vyčíst nejde: schéma říká `callback: string`, ale ne která jména existují, a o operátorech filtru nemluví vůbec.
