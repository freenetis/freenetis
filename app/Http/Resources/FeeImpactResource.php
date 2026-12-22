<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Fees\FeeChange;
use App\Domain\Fees\FeeImpact;
use App\Domain\Operators\Queries\OperatorsRead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One section of what a write asks the reader to agree to.
 *
 * @property FeeImpact $resource
 */
final class FeeImpactResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $operators = app(OperatorsRead::class);
        $affiliation = $this->resource->affiliation;

        return [
            'title' => $operators->severalInATenant($affiliation->tenant_id) ? $operators->names()[$affiliation->operator_id] ?? null : null,
            'rows' => [
                ...array_merge(...array_map($this->change(...), $this->resource->changes)),
                [
                    'label' => __('fees.balance'),
                    'money' => ['from' => (float) $this->resource->before, 'to' => (float) $this->resource->after],
                ],
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function change(FeeChange $change): array
    {
        $kind = $change->kind->value;
        $rows = [];

        if ($change->removed !== []) {
            $rows[] = ['label' => __("fees.removed.{$kind}"), 'count' => count($change->removed), 'amount' => (float) $change->removedAmount()];
        }

        if ($change->added !== []) {
            $rows[] = ['label' => __("fees.added.{$kind}"), 'count' => count($change->added), 'amount' => (float) $change->addedAmount()];
        }

        return $rows;
    }
}
