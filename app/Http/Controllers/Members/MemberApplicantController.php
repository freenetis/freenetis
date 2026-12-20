<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\ApplicantsOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberApplicantTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Legacy `Members_Controller::applicants`, without the approval it writes. */
final class MemberApplicantController extends Controller
{
    public function index(Request $request, ApplicantsOverview $applicants, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberApplicantTable::for($user);

        return $table->answer($table->rows($applicants->query(), $request));
    }
}
