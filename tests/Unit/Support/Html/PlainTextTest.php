<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Html;

use App\Support\Html\PlainText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlainTextTest extends TestCase
{
    #[DataProvider('texts')]
    public function test_it_reads_as_the_html_looks(?string $html, ?string $expected): void
    {
        $this->assertSame($expected, PlainText::of($html));
    }

    /** @return array<string, array{?string, ?string}> */
    public static function texts(): array
    {
        return [
            'nothing' => [null, null],
            'plain text' => ["Nejde internet\nod rána", "Nejde internet\nod rána"],
            'a tag' => ['<b>Nejde</b> internet', 'Nejde internet'],
            'a line break' => ['první<br>druhý<br />třetí', "první\ndruhý\ntřetí"],
            'paragraphs' => ['<p>první</p><p>druhý</p>', "první\ndruhý"],
            'a paragraph after a text' => ['první<p>druhý</p><b>třetí</b><div>čtvrtý</div>', "první\ndruhý\ntřetí\nčtvrtý"],
            'a block after a space' => ['první <b>x</b> <div>druhý</div>', "první x\ndruhý"],
            'an empty line' => ['první<br><br>druhý', "první\n\ndruhý"],
            'an empty paragraph' => ['<p>první</p><p>&nbsp;</p><p>druhý</p>', "první\n\ndruhý"],
            'an empty line of an editor' => ['<div>první</div><div><br></div><div>druhý</div>', "první\n\ndruhý"],
            'a break at the end of a block' => ['<p>první<br></p><p>druhý</p>', "první\ndruhý"],
            'a break with a line end in the source' => ["08:00 - 10:00\n<br/>Výpadek<br>\r\nproudu", "08:00 - 10:00\nVýpadek\nproudu"],
            'blocks on lines of their own in the source' => ["<p>první</p>\n\n<p>druhý</p>", "první\ndruhý"],
            'lines written without markup' => ["kabel & zásuvka\n  - první\n\n  - druhá", "kabel & zásuvka\n  - první\n\n  - druhá"],
            'preformatted text' => ["<pre>if x\n    y</pre>", "if x\n    y"],
            'a table with a line per cell' => ["<table>\n<tr>\n<td>rychlost</td>\n<td>5 Mb</td>\n</tr>\n</table>", 'rychlost 5 Mb'],
            'a list of terms' => ['<dl><dt>a</dt><dd>b</dd></dl>c<hr>d', "a\nb\nc\nd"],
            'a table' => ['<table><tr><td>rychlost</td><td>5 Mb</td></tr><tr><td>ping</td><td>9 ms</td></tr></table>', "rychlost 5 Mb\nping 9 ms"],
            'an entity' => ['rychlost &lt; 5 &amp; &quot;ping&quot;&nbsp;roste', 'rychlost < 5 & "ping" roste'],
            'a written tag' => ['napište &lt;b&gt;', 'napište <b>'],
            'a sign that opens no tag' => ['rychlost <5 Mb, ping > 100', 'rychlost <5 Mb, ping > 100'],
            'a style of an e-mail' => ['<style>p { color: red }</style><p>Dobrý den</p>', 'Dobrý den'],
            'Czech letters' => ['<i>Příliš žluťoučký</i>', 'Příliš žluťoučký'],
        ];
    }
}
