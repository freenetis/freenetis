<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Users\Queries\UserTenants;
use App\Http\Controllers\Controller;
use App\Http\Resources\AffiliationAccountResource;
use App\Models\Affiliation;

final class AffiliationAccountController extends Controller
{
    public function show(Affiliation $affiliation, UserTenants $tenants): AffiliationAccountResource
    {
        $affiliation->load(['creditAccount' => fn ($query) => $query
            ->with([
                'variableSymbols',
                'commentsThread.comments' => fn ($comments) => $comments
                    ->with('user')
                    ->latest('datetime')
                    ->latest('id'),
            ])
            ->withSum('entranceFeeTransfers as entrance_fee_paid', 'amount')]);

        $tenants->prepare($affiliation->creditAccount?->commentsThread?->comments->pluck('user') ?? []);

        return AffiliationAccountResource::make($affiliation);
    }
}
