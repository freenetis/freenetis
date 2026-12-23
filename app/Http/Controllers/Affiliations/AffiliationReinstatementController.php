<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\RestoreMembership;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\ReinstatementForm;
use App\Http\Requests\Members\RestoreMembershipRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\WriteAnswer;
use App\Models\Affiliation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

/** A membership that ended, or was to end, goes on. */
final class AffiliationReinstatementController extends Controller
{
    public function create(Affiliation $affiliation): FormResource
    {
        return FormResource::make(ReinstatementForm::for($affiliation));
    }

    public function store(RestoreMembershipRequest $request, Affiliation $affiliation, RestoreMembership $restore, #[CurrentUser] User $user): WriteAnswer
    {
        $type = $request->values()['type'] ?? null;
        $restore->handle($affiliation, is_numeric($type) ? (int) $type : ReinstatementForm::defaultType(), $request->header('X-Confirm'), $user->id);

        return WriteAnswer::ofMember($affiliation, (string) __($affiliation->isCustomer() ? 'memberships.messages.relation_restored' : 'memberships.messages.restored'));
    }
}
