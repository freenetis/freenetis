<?php

declare(strict_types=1);

namespace App\Support\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Throwable;

/** Turns a document written in HTML into an A4 PDF. The HTML may load nothing but `data:` images. */
final class PdfRenderer
{
    public function render(string $html): string
    {
        $document = new Dompdf($this->options());
        $document->loadHtml($html, 'UTF-8');
        $document->setPaper('A4');
        $document->render();

        return (string) $document->output();
    }

    /**
     * Every page of the attachment follows the document, each of its own size and orientation.
     *
     * @throws UnreadablePdf
     */
    public function append(string $document, string $attachment): string
    {
        $joined = new Fpdi;
        $joined->SetAutoPageBreak(false);
        $this->addPages($joined, $document);

        try {
            $this->addPages($joined, $attachment);
            $written = $joined->Output('S');
        } catch (Throwable $unreadable) {
            throw new UnreadablePdf($unreadable->getMessage(), $unreadable->getCode(), previous: $unreadable);
        }

        return is_string($written) ? $written : throw new UnreadablePdf('Nothing was written.');
    }

    private function addPages(Fpdi $joined, string $pdf): void
    {
        $pages = $joined->setSourceFile(StreamReader::createByString($pdf));

        for ($number = 1; $number <= $pages; $number++) {
            $page = $joined->importPage($number);
            $size = $joined->getTemplateSize($page);

            if (! is_array($size)) {
                throw new UnreadablePdf("Page {$number} has no size.");
            }

            $joined->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $joined->useTemplate($page);
        }
    }

    private function options(): Options
    {
        $work = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($work);

        return new Options([
            'defaultMediaType' => 'print',
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'allowedProtocols' => ['data://' => ['rules' => []]],
            'chroot' => $work,
            'tempDir' => $work,
            'fontCache' => $work,
        ]);
    }
}
