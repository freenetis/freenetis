<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Navigation\NavigationCount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NavigationCount */
final class NavigationCountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'count' => $this->count,
            'tone' => $this->when($this->tone !== null, $this->tone),
        ];
    }
}
