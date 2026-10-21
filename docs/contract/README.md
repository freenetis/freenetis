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

## Co tady není

**Tvar odpovědí.** Ten je zmrazený ve frontendovém balíčku: zod schémata v `../Freenetis/frontend/contract/` a z nich vygenerovaná JSON Schema v `contract/schema/*.json`. Kontraktový test nové verze čte přímo je — opisovat je sem by znamenalo mít dvě pravdy.

Tenhle katalog drží to, co ze schématu vyčíst nejde: schéma říká `callback: string`, ale ne která jména existují, a o operátorech filtru nemluví vůbec.
