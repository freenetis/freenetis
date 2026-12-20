<?php

declare(strict_types=1);

namespace App\Http\Tables\Network;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\RecordActions;
use App\Models\Vlan;

/**
 * What the detail of a VLAN offers; a deleted VLAN leaves nothing to show, so its page goes to the listing.
 *
 * @extends RecordActions<Vlan>
 */
final class VlanActions extends RecordActions
{
    protected string $translations = 'vlans';

    protected function actions(): array
    {
        return [
            Action::edit('vlans')->scope(Action::SCOPE_RECORD)->can('update'),
            Action::delete('vlans')->scope(Action::SCOPE_RECORD)->after('open_listing', 'vlans')->can('forceDelete'),
        ];
    }
}
