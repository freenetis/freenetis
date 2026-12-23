<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MembersToChoose;
use App\Http\Controllers\Controller;
use App\Http\Tables\Schema\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MemberOptionController extends Controller
{
    public function index(Request $request, MembersToChoose $members): JsonResponse
    {
        $labels = [];

        foreach ($members->matching($request->string('search')->toString()) as $member) {
            $labels[$member->id] = $member->choiceLabel();
        }

        return new JsonResponse(Options::from($labels));
    }
}
