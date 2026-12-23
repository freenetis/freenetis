<?php

declare(strict_types=1);

namespace App\Http\Documents;

use App\Domain\Members\Queries\RegistrationDocuments;
use App\Exceptions\Conflict;
use App\Models\Affiliation;
use App\Support\Html\SafeHtml;
use App\Support\Pdf\PdfRenderer;
use App\Support\Pdf\UnreadablePdf;
use App\Support\Settings\Settings;
use App\Support\Uploads\TenantFile;
use finfo;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;

/** The application for membership as it is printed, with the logo, the texts and the attachment of the settings. */
final readonly class RegistrationPrint
{
    public function __construct(
        private RegistrationDocuments $documents,
        private Settings $settings,
        private TenantFile $files,
        private SafeHtml $html,
        private PdfRenderer $pdf,
    ) {}

    public function html(Affiliation $affiliation): string
    {
        return View::make('documents.registration', [
            'document' => $this->documents->of($affiliation, App::getLocale()),
            'logo' => $this->logo(),
            'info' => $this->html->clean($this->settings->string('registration_info')),
            'license' => $this->html->clean($this->settings->string('registration_license')),
        ])->render();
    }

    /** An attachment that is set and cannot be read refuses the document, so none goes out without it unnoticed. */
    public function pdf(Affiliation $affiliation): string
    {
        $document = $this->pdf->render($this->html($affiliation));
        $attached = $this->settings->string('registration_document');

        if ($attached === '') {
            return $document;
        }

        $attachment = $this->files->read($attached) ?? throw new Conflict((string) __('registration.unreadable_attachment'));

        try {
            return $this->pdf->append($document, $attachment);
        } catch (UnreadablePdf $unreadable) {
            report($unreadable);

            throw new Conflict((string) __('registration.unreadable_attachment'));
        }
    }

    private function logo(): ?string
    {
        $image = $this->files->read($this->settings->string('registration_logo'));

        return $image !== null && $this->isJpeg($image)
            ? 'data:image/jpeg;base64,'.base64_encode($image)
            : null;
    }

    /** The start is asked first, as reading the size of what is no image at all is an error. */
    private function isJpeg(string $image): bool
    {
        return new finfo(FILEINFO_MIME_TYPE)->buffer($image) === 'image/jpeg' && @getimagesizefromstring($image) !== false;
    }
}
