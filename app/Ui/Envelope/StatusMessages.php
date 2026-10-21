<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

/**
 * Hlášky, které odejdou v `_global.status_messages`.
 *
 * Stará verze je drží v relaci a vybírá je šablona. Tady je sbírá jeden
 * objekt na požadavek: akce do něj přidá hlášku, obálka ji vybere. Co má
 * přežít přesměrování, přidá middleware z `session()->flash()`.
 */
final class StatusMessages
{
    public const string SESSION_KEY = 'status_messages';

    /** @var list<StatusMessage> */
    private array $messages = [];

    public function add(StatusMessage $message): void
    {
        $this->messages[] = $message;
    }

    public function success(string $message): void
    {
        $this->add(StatusMessage::success($message));
    }

    public function error(string $message): void
    {
        $this->add(StatusMessage::error($message));
    }

    /** @return list<StatusMessage> */
    public function all(): array
    {
        return $this->messages;
    }

    /** @return list<array{message: string, type: int}> */
    public function toArray(): array
    {
        return array_map(static fn (StatusMessage $m): array => $m->toArray(), $this->messages);
    }

    /**
     * Vybere hlášky a vyprázdní se, aby se jedna hláška neposlala dvakrát.
     *
     * @return list<array{message: string, type: int}>
     */
    public function drain(): array
    {
        $drained = $this->toArray();
        $this->messages = [];

        return $drained;
    }
}
