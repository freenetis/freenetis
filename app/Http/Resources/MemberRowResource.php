<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Http\Resources\Concerns\ListsColumns;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `MembersOverview`, so it reads the values that query computed beside the member's own.
 *
 * @mixin Member
 *
 * @property Member $resource
 */
final class MemberRowResource extends JsonResource
{
    use ListsActions;
    use ListsColumns;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'type_name' => $this->text('type_name'),
            'registration' => (bool) $this->registration,
            'street' => $this->text('street'),
            'street_number' => $this->text('street_number'),
            'town' => $this->text('town'),
            'quarter' => $this->text('quarter'),
            'sequence_name' => $this->when($this->declares('sequence_name'), fn (): ?string => $this->text('sequence_name')),
            'sequence_number' => $this->when($this->declares('sequence_number'), fn () => $this->sequence_number),
            'balance' => $this->when($this->declares('balance'), fn (): ?string => $this->money('balance')),
            'account_comment' => $this->when($this->declares('balance'), fn (): ?string => $this->text('a_comment')),
            'redirect' => $this->when($this->declares('redirect'), fn (): ?string => $this->text('redirect')),
            'redirect_text' => $this->when($this->declares('redirect'), fn (): ?string => $this->text('redirect_text')),
            'whitelisted' => $this->when($this->declares('whitelisted'), fn (): int => $this->whitelistState()),
            'entrance_date' => $this->when($this->declares('entrance_date'), fn () => $this->entrance_date?->toDateString()),
            'leaving_date' => $this->when($this->declares('leaving_date'), fn () => $this->leaving_date?->toDateString()),
            'entrance_fee' => $this->when($this->declares('entrance_fee'), fn (): ?string => $this->money('entrance_fee')),
            'comment' => $this->when($this->declares('comment'), fn () => $this->comment),
            'organization_identifier' => $this->when(
                $this->declares('organization_identifier'),
                fn () => $this->organization_identifier,
            ),
            'vat_organization_identifier' => $this->when(
                $this->declares('vat_organization_identifier'),
                fn () => $this->vat_organization_identifier,
            ),
            'variable_symbol' => $this->when($this->declares('variable_symbol'), fn (): ?string => $this->text('variable_symbol')),
            'actions' => $this->actions(),
        ];
    }

    private function whitelistState(): int
    {
        $state = $this->resource->getAttribute('whitelisted');

        return is_numeric($state) ? (int) $state : 0;
    }

    private function text(string $attribute): ?string
    {
        $value = $this->resource->getAttribute($attribute);

        return is_scalar($value) ? (string) $value : null;
    }

    /** Money travels as a string with two decimals. */
    private function money(string $attribute): ?string
    {
        $value = $this->resource->getAttribute($attribute);

        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : null;
    }
}
