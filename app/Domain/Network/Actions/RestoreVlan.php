<?php

declare(strict_types=1);

namespace App\Domain\Network\Actions;

use App\Exceptions\Conflict;
use App\Models\Vlan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** An archived VLAN gave its tag up; it comes back only while no VLAN in use holds the tag. */
final class RestoreVlan
{
    public function handle(Vlan $vlan): Vlan
    {
        if ($this->taken($vlan)) {
            throw $this->conflict($vlan);
        }

        try {
            DB::transaction(static fn (): bool => $vlan->forceFill(['deleted_by' => null, 'deleted_note' => null])->restore());
        } catch (UniqueConstraintViolationException) {
            throw $this->conflict($vlan);
        }

        return $vlan;
    }

    private function taken(Vlan $vlan): bool
    {
        return $vlan->tag_802_1q !== null
            && Vlan::query()->where('tag_802_1q', $vlan->tag_802_1q)->exists();
    }

    private function conflict(Vlan $vlan): Conflict
    {
        return new Conflict((string) __('vlans.messages.tag_taken', ['tag' => $vlan->tag_802_1q]));
    }
}
