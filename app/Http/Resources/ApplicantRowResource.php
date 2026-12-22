<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsActions;
use App\Http\Resources\Concerns\ListsColumns;
use App\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `ApplicantsOverview`, with the address it joins beside the applicant's own values.
 *
 * @mixin Member
 *
 * @property Member $resource
 */
final class ApplicantRowResource extends JsonResource
{
    use FormatsMoments;
    use ListsActions;
    use ListsColumns;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'affiliation_id' => $this->resource->getAttribute('affiliation_id'),
            'name' => $this->name,
            'operator' => $this->when($this->declares('operator'), fn (): ?string => $this->text('operator')),
            'street' => $this->text('street'),
            'street_number' => $this->text('street_number'),
            'town' => $this->text('town'),
            'applicant_registration_datetime' => $this->registered(),
            'applicant_connected_from' => $this->text('applicant_connected_from'),
            'registration' => (bool) $this->registration,
            'comment' => $this->comment,
            'actions' => $this->actions(),
        ];
    }

    private function registered(): ?string
    {
        $moment = $this->resource->getAttribute('applicant_registration_datetime');

        return $moment instanceof CarbonInterface ? $this->moment($moment) : null;
    }

    private function text(string $attribute): ?string
    {
        $value = $this->resource->getAttribute($attribute);

        return is_scalar($value) ? (string) $value : null;
    }
}
