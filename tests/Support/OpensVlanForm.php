<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Forms\Network\VlanForm;
use App\Models\Vlan;

/** The `If-Match` of a VLAN's edit form opened now, as the frontend sends it back. */
trait OpensVlanForm
{
    /** @return array{If-Match: string} */
    private function opened(Vlan $vlan): array
    {
        return ['If-Match' => '"'.VlanForm::for($vlan->refresh())->version().'"'];
    }
}
