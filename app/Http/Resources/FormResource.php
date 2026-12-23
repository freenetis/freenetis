<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Forms\Schema\Form;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use stdClass;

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

    /** A form with nothing to fill in still holds a map of values, not a list. */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $answer = $response->getData();

        if ($answer instanceof stdClass && $answer->data === []) {
            $answer->data = new stdClass;
            $response->setData($answer);
        }
    }
}
