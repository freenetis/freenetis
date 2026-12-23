<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Http\Controllers\Controller;
use App\Http\Documents\DocumentFormat;
use App\Http\Documents\RegistrationPrint;
use App\Models\Affiliation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The application for membership to be printed and signed. */
final class RegistrationExportController extends Controller
{
    public function show(Request $request, Affiliation $affiliation, RegistrationPrint $print): Response
    {
        $request->validate(['format' => ['required', Rule::enum(DocumentFormat::class)]]);
        $format = DocumentFormat::from($request->string('format')->value());
        $name = Str::slug(__('registration.file').'-'.$affiliation->member?->name);

        return $format->respond($format === DocumentFormat::Pdf ? $print->pdf($affiliation) : $print->html($affiliation), $name);
    }
}
