<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use App\Http\Controllers\Controller;
use App\Http\Tables\Schema\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TownOptionController extends Controller
{
    public function index(Request $request, Places $places): JsonResponse
    {
        $labels = [];

        foreach ($places->towns($request->string('search')->toString()) as $town) {
            $labels[$town->id] = FoundTown::of($town)->label();
        }

        return new JsonResponse(Options::from($labels));
    }
}
