<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Affiliation;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * What a write answers (`contract/app/formMeta.ts`): the id of the record written and what to tell the reader. The
 * record itself is read at its own address, with the rights of that address.
 */
final class WriteAnswer implements Responsable
{
    private int $status = 200;

    /** @var array<string, mixed> */
    private array $meta;

    private bool $isSecret = false;

    private function __construct(private readonly mixed $id, string $message)
    {
        $this->meta = ['message' => $message];
    }

    public static function of(Model $record, string $message): self
    {
        return new self($record->getKey(), $message);
    }

    /** A membership is shown on the page of its member. */
    public static function ofMember(Affiliation $affiliation, string $message): self
    {
        return new self($affiliation->member_id, $message);
    }

    /** The record is gone, or there were several. */
    public static function withoutRecord(string $message): self
    {
        return new self(null, $message);
    }

    public function created(): self
    {
        $this->status = 201;

        return $this;
    }

    /** @param  list<string>  $warnings  what of the write did not work out */
    public function warnings(array $warnings): self
    {
        if ($warnings !== []) {
            $this->meta['warnings'] = $warnings;
        }

        return $this;
    }

    /** Told in this answer only, which nobody may keep. */
    public function oneTimePassword(?string $password): self
    {
        $this->isSecret = true;

        if ($password !== null) {
            $this->meta['one_time_password'] = $password;
        }

        return $this;
    }

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse(
            [...$this->id === null ? [] : ['data' => ['id' => $this->id]], 'meta' => $this->meta],
            $this->status,
            $this->isSecret ? ['Cache-Control' => 'no-store'] : [],
        );
    }
}
