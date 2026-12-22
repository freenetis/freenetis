<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\Actions\CreatePlace;
use App\Http\Controllers\Controller;
use App\Http\Forms\Addresses\StreetForm;
use App\Http\Requests\Addresses\StoreStreetRequest;
use App\Http\Resources\CreatedOption;
use App\Http\Resources\FormResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Adding a street to those an address is chosen from; the rest of the agenda is not ported yet. */
final class StreetController extends Controller
{
    public function create(Request $request): FormResource
    {
        return FormResource::make(StreetForm::in($request->string('town')->toString()));
    }

    public function store(StoreStreetRequest $request, CreatePlace $create): JsonResponse
    {
        $values = $request->values();
        $street = $create->streetIn($values['town_id'], $request->safe()->string('street')->toString());

        return CreatedOption::of($street->id, $street->street, (string) __('addresses.messages.street_saved'));
    }
}
