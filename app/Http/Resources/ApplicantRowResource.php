<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Member;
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

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'street' => $this->text('street'),
            'street_number' => $this->text('street_number'),
            'town' => $this->text('town'),
            'applicant_registration_datetime' => $this->moment($this->applicant_registration_datetime),
            'applicant_connected_from' => $this->applicant_connected_from?->toDateString(),
            'registration' => (bool) $this->registration,
            'comment' => $this->comment,
            'actions' => $this->actions(),
        ];
    }

    private function text(string $attribute): ?string
    {
        $value = $this->resource->getAttribute($attribute);

        return is_scalar($value) ? (string) $value : null;
    }
}
