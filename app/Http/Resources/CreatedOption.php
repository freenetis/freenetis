<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\JsonResponse;

/** The answer to a record created from a choice of another form (`Field::creatable`): the choice takes `meta.option`. */
final class CreatedOption
{
    public static function of(int $id, string $label, string $message): JsonResponse
    {
        return new JsonResponse([
            'data' => ['id' => $id],
            'meta' => ['message' => $message, 'option' => ['value' => $id, 'label' => $label]],
        ], 201);
    }
}
