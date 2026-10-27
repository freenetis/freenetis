<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

/**
 * Jedna stránka tak, jak ji frontend dostane: jméno pohledu a jeho obsah.
 *
 * Obsah smí nést další `UiPayload` — grid, formulář —, které se rozbalí
 * až tady. Controller tím nemusí vědět nic o tvaru odpovědi.
 */
final readonly class UiView implements Responsable
{
    /** @param array<string, mixed> $data */
    private function __construct(
        public string $name,
        public array $data,
        public int $status = 200,
    ) {}

    /** @param array<string, mixed> $data */
    public static function make(string $name, array $data = []): self
    {
        return new self($name, $data);
    }

    /**
     * Odmítnutý požadavek: frontend z něj čte větu, kterou ukáže.
     *
     * Jméno pohledu je `statesbox` proto, že podle něj ho frontend pozná
     * (`components/providers/freenetis/errors.ts`).
     */
    public static function refused(string $message, int $status): self
    {
        return new self('statesbox', ['message' => $message], $status);
    }

    /** Tatáž stránka s jiným stavovým kódem — formulář, který neprošel validací, je 422. */
    public function withStatus(int $status): self
    {
        return new self($this->name, $this->data, $status);
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return array_map(
            static fn (mixed $value): mixed => $value instanceof UiPayload ? $value->toUiArray() : $value,
            $this->data,
        );
    }

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse(Envelope::view(
            $this->toUiArray(),
            $this->name,
            Envelope::uriOf($request->path()),
            app(StatusMessages::class)->drain(),
        ), $this->status);
    }
}
