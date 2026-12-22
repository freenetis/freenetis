<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use App\Http\Controllers\Controller;
use App\Http\Tables\Schema\Options;
use App\Models\Town;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StreetOptionController extends Controller
{
    /** Without a town, or in one the register offers and we do not have, there is no street of ours to pick. */
    public function index(Request $request, Places $places): JsonResponse
    {
        $town = $places->chosenTown($request->string('town')->toString());
        $town = $town instanceof FoundTown ? $places->townLike($town) : $town;
        $labels = [];

        if ($town instanceof Town) {
            foreach ($places->streets($town->id, $request->string('search')->toString()) as $street) {
                $labels[$street->id] = $street->street;
            }
        }

        return new JsonResponse(Options::from($labels));
    }
}
