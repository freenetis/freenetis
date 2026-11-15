<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\VariableSymbol;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin VariableSymbol */
final class VariableSymbolResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'variable_symbol' => $this->variable_symbol,
        ];
    }
}
