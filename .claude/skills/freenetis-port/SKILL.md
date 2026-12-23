---
name: freenetis-port
description: "Port of a FreenetIS agenda or page from the legacy version (Kohana) to Laravel and the new frontend. Use when asked to convert, port or propose the conversion of an agenda („převeď adresy“, „pokračuj krokem 5.x“), or to take over a function the new version still lacks."
---

# Port of a FreenetIS agenda

The port follows the **playbook**: `docs/port-playbook.md` in the backend. This
skill says where things are and in what order to read them.

## Where things are

| what | where |
| --- | --- |
| backend | `/Users/jakubjuracka/Documents/Projects/PHP/freenetis-laravel`, branch `develop-backend-laravel` |
| frontend | `/Users/jakubjuracka/Documents/Projects/PHP/freenetis-frontend-laravel`, branch `develop-laravel` |
| old version | `/Users/jakubjuracka/Documents/Projects/PHP/Freenetis`, branch `develop-frontend`; read only |
| production frontend | `/Users/jakubjuracka/Documents/Projects/PHP/Freenetis/frontend`, read with `git show main:…` |
| plan, glossary, functions of `enterprise` | `/Users/jakubjuracka/.claude/plans-recovered/`; the owner's, read only |

## Steps

1. Read `CLAUDE.md` of the backend and `AGENTS.md` of the frontend in full,
   unless they are in your context already: a session opened over another
   folder does not load them. Done when you can name the documents they order
   you to read before a listing, a form and a deletion.
2. Read the playbook in full and the agenda's rows in
   `docs/porting/deferred.md`, with its sections „Společné části“ and „S každou
   agendou“. Done when you know which step the agenda is at:
   `docs/porting/proposals/` and the commits with the task's ID say so, on the
   agenda's branch too; none of them means step 0.
3. Take the names of things from `GLOSSARY.md`; a term it lacks goes into the
   proposal.
4. Go through the playbook step by step, each until its „Hotovo“ holds. Put the
   steps on the task list. Step 2 ends with a question to the owner, and the
   turn ends with it: code comes after the answer.

Write to the owner in Czech.
