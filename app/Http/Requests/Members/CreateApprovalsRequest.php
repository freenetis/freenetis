<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Exceptions\Conflict;
use App\Http\Requests\Concerns\PicksAffiliations;
use App\Models\Affiliation;
use App\Models\Operator;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

final class CreateApprovalsRequest extends FormRequest
{
    use PicksAffiliations;

    public function authorize(): Response
    {
        return $this->mayApprove();
    }

    /** The operator with those of the picked who are still applicants. */
    public function applicants(): Operator
    {
        $applicants = $this->picked()->affiliations->filter(static fn (Affiliation $affiliation): bool => $affiliation->isApplicant())->values();

        return $applicants->isEmpty()
            ? throw new Conflict((string) __('memberships.messages.not_applicant'))
            : $this->picked()->setRelation('affiliations', $applicants);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [];
    }
}
