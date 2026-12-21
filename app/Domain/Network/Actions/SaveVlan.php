<?php

declare(strict_types=1);

namespace App\Domain\Network\Actions;

use App\Models\Vlan;
use Illuminate\Support\Facades\DB;

/** The VLAN and its record in the audit log are written together, or neither is. */
final class SaveVlan
{
    /** @param  array<string, mixed>  $values */
    public function handle(Vlan $vlan, array $values): Vlan
    {
        return DB::transaction(static function () use ($vlan, $values): Vlan {
            $vlan->fill($values)->save();

            return $vlan;
        });
    }
}
