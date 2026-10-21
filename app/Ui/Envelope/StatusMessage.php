<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

final readonly class StatusMessage
{
    public function __construct(
        public string $message,
        public StatusMessageType $type,
    ) {}

    public static function success(string $message): self
    {
        return new self($message, StatusMessageType::Success);
    }

    public static function warning(string $message): self
    {
        return new self($message, StatusMessageType::Warning);
    }

    public static function error(string $message): self
    {
        return new self($message, StatusMessageType::Error);
    }

    public static function info(string $message): self
    {
        return new self($message, StatusMessageType::Info);
    }

    /** @return array{message: string, type: int} */
    public function toArray(): array
    {
        return ['message' => $this->message, 'type' => $this->type->value];
    }

    /**
     * Hláška, která přečkala přesměrování v relaci.
     *
     * Co v relaci leží, není pod kontrolou typů — mohl to tam dát starší
     * požadavek, jiná verze aplikace nebo nikdo. Nečitelná hláška se
     * proto stane informací, ne výjimkou uprostřed vykreslování stránky.
     *
     * @param  array{message?: mixed, type?: mixed}  $stored
     */
    public static function fromArray(array $stored): self
    {
        $type = $stored['type'] ?? null;

        return new self(
            is_scalar($stored['message'] ?? null) ? (string) $stored['message'] : '',
            (is_int($type) ? StatusMessageType::tryFrom($type) : null) ?? StatusMessageType::Info,
        );
    }
}
