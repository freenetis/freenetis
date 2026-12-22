# Prostý text a HTML při portu agendy

Stará verze escapovala text při ukládání (`Forge::as_array()`) a pohled ho
vypsal, jak byl. Nová ho má v databázi **prostý** a escapuje až výpis: React
sám, Blade přes `{{ }}`. Převod staré hodnoty dekóduje.

## Co drží HTML

| sloupec | kde se HTML bere |
| --- | --- |
| `devices.comment` | editor, čištěné při uložení |
| `email_queues.body`, `mail_messages.body` | tělo zprávy |
| `messages.text`, `messages.email_text` | šablony |
| `tickets.comment`, `tickets_comments.comment` | editor a e-mail, značky přidává i aplikace |
| `tickets_changes_details.old_value`, `new_value` | jen u `comment` a `added_comment` |

Všechno ostatní je prostý text. Verdikt každého sloupce drží
`App\Legacy\Schema\EscapedText`.

## Co z toho plyne pro port

- Prostý text pošle Resource beze změny a stránka ho vypíše jako text. Pryč
  jdou `decodeText`, `decodeHtmlEntities`, `removeHtmlTags`, `sanitizeHtml`
  a `Callbacks.comment_html`: text mezi `<` a `>` by zmizel a napsané `&lt;`
  by se změnilo. Řádky drží `whitespace-pre-line`.
- `CommentPanel` dostane `format="text"`; bez něj čeká HTML.
- HTML se vkládá přes `sanitizeHtml`. Kde místo unese jen text (buňka
  výpisu), pošle ho Resource přes `App\Support\Html\PlainText`.
- Hledání nad HTML sloupcem prochází i značky a entity: `ping < 5` nenajde
  uložené `ping &lt; 5`. Vyřeší to port agendy tiketů.
- Formulář ukládá, co uživatel napsal, a neescapuje.
