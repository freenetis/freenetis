<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\AddressInput;
use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\Queries\LocateAddress;
use App\Http\Controllers\Controller;
use App\Models\AddressPoint;
use App\Models\User;
use App\Services\ServiceUnavailable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AddressCoordinateController extends Controller
{
    public function show(Request $request, LocateAddress $locate, #[CurrentUser] User $user): JsonResponse
    {
        $address = new AddressInput(
            $request->integer('country'),
            $request->string('town')->toString(),
            $request->string('street')->toString(),
            $request->string('number')->trim()->toString(),
            null,
        );

        try {
            $place = $locate->find($address, $user->can('viewAny', AddressPoint::class));
        } catch (ServiceUnavailable $exception) {
            report($exception);

            return new JsonResponse(['value' => null, 'notice' => __('addresses.map_unavailable')]);
        }

        return new JsonResponse(['value' => $place?->toText(), 'notice' => $place instanceof Coordinates ? null : __('addresses.place_not_found')]);
    }
}
