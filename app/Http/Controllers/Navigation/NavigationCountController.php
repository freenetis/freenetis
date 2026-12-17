<?php

declare(strict_types=1);

namespace App\Http\Controllers\Navigation;

use App\Domain\Navigation\Queries\NavigationCounts;
use App\Http\Controllers\Controller;
use App\Http\Resources\NavigationCountResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class NavigationCountController extends Controller
{
    public function index(NavigationCounts $counts, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        return NavigationCountResource::collection($counts->for($user));
    }
}
