<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\Actions\CreatePlace;
use App\Domain\Addresses\FoundTown;
use App\Http\Controllers\Controller;
use App\Http\Forms\Addresses\TownForm;
use App\Http\Requests\Addresses\StoreTownRequest;
use App\Http\Resources\CreatedOption;
use App\Http\Resources\FormResource;
use Illuminate\Http\JsonResponse;

/** Adding a town to those an address is chosen from; the rest of the agenda is not ported yet. */
final class TownController extends Controller
{
    public function create(): FormResource
    {
        return FormResource::make(TownForm::for());
    }

    public function store(StoreTownRequest $request, CreatePlace $create): JsonResponse
    {
        $values = $request->safe();
        $town = $create->town(new FoundTown(
            $values->string('zip_code')->toString(),
            $values->string('town')->toString(),
            $values->string('quarter')->toString(),
        ));

        return CreatedOption::of($town->id, FoundTown::of($town)->label(), (string) __('addresses.messages.town_saved'));
    }
}
