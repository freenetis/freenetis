<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Schema\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserOptionController extends Controller
{
    public function index(Request $request, UsersOverview $users): JsonResponse
    {
        $labels = [];

        foreach ($users->toChoose($request->string('search')->toString()) as $user) {
            $labels[$user->id] = $user->choiceLabel();
        }

        return new JsonResponse(Options::from($labels));
    }
}
