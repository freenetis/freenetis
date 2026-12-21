<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of a list widget: a page the reader marked, by the path the frontend writes after its language.
 *
 * @property UserFavouritePage $resource
 */
final class FavouritePageResource extends JsonResource
{
    /** @return array{label: string, target: string} */
    public function toArray(Request $request): array
    {
        return [
            'label' => (string) $this->resource->title,
            'target' => $request->user() instanceof User ? $this->resource->address($request->user()) : (string) $this->resource->page,
        ];
    }
}
