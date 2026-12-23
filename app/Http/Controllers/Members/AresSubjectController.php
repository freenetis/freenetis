<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\SubjectLookup;
use App\Http\Controllers\Controller;
use App\Services\ServiceUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What the button beside the identifier of an organization fills: by the identifier, or by the name and the town. */
final class AresSubjectController extends Controller
{
    public function show(Request $request, SubjectLookup $lookup): JsonResponse
    {
        // The pattern refuses what is not UTF-8, which could not be sent on.
        $request->validate([
            'organization_identifier' => ['nullable', 'string', 'max:30', 'regex:/^.*$/su'],
            'name' => ['nullable', 'string', 'max:255', 'regex:/^.*$/su'],
        ]);
        $identifier = (string) preg_replace('/\s+/u', '', $request->string('organization_identifier')->toString());
        $name = $request->string('name')->trim()->limit(100, '')->toString();

        try {
            $values = match (true) {
                $identifier !== '' => ctype_digit($identifier) ? $lookup->byIdentifier(str_pad($identifier, 8, '0', STR_PAD_LEFT)) : null,
                $name !== '' => $lookup->byName($name, $request->input('town_id')),
                default => null,
            };
        } catch (ServiceUnavailable $exception) {
            report($exception);

            return new JsonResponse(['values' => null, 'notice' => __('members.ares.unavailable')]);
        }

        return new JsonResponse(['values' => $values, 'notice' => $values === null ? __($identifier === '' && $name !== '' ? 'members.ares.not_found_by_name' : 'members.ares.not_found') : null]);
    }
}
