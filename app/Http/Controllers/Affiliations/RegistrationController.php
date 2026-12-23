<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\MarkRegistrations;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\RegistrationsForm;
use App\Http\Requests\Members\EditRegistrationsRequest;
use App\Http\Requests\Members\UpdateRegistrationsRequest;
use App\Http\Resources\FormResource;
use Illuminate\Http\JsonResponse;

/** Whether the picked members have handed their application in. */
final class RegistrationController extends Controller
{
    public function edit(EditRegistrationsRequest $request): JsonResponse
    {
        return $request->inTheirTenant(static fn (): JsonResponse => FormResource::make(RegistrationsForm::for($request->picked()))->response());
    }

    public function update(UpdateRegistrationsRequest $request, MarkRegistrations $mark): JsonResponse
    {
        $picked = $request->picked()->affiliations;
        $request->inTheirTenant(static fn () => $mark->handle($picked, $request->boolean('registration')));

        $warnings = $request->goneMeanwhile();

        return new JsonResponse(['meta' => [
            'message' => __('memberships.messages.registrations_saved', ['count' => $picked->count()]),
            ...$warnings === [] ? [] : ['warnings' => $warnings],
        ]]);
    }
}
