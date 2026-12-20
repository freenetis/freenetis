<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Forms\Schema\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A form for the frontend to draw: `data` are the values it opens with, `meta` its groups and where it is sent.
 *
 * @property Form $resource
 */
final class FormResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return $this->resource->data();
    }

    /** @return array<string, mixed> */
    public function with(Request $request): array
    {
        return ['meta' => $this->resource->describe()];
    }
}
