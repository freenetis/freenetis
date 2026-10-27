<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

/**
 * Odpověď na uložený formulář: nic se nevykresluje, frontend jde jinam
 * (kontrakt `redirectOnly`). Hlášky, které akce přidala, jdou s ní.
 */
final readonly class UiRedirect implements Responsable
{
    private function __construct(private string $target) {}

    /** @param  string  $target  relativní cesta bez jazyka, např. `vlans/show/12` */
    public static function to(string $target): self
    {
        return new self($target);
    }

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse(Envelope::redirect(
            true,
            Envelope::uriOf($request->path()),
            app(StatusMessages::class)->drain(),
            $this->target,
        ));
    }
}
