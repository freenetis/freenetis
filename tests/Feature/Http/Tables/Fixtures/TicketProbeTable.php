<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables\Fixtures;

use App\Http\Resources\TicketResource;
use App\Http\Tables\Schema\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A listing of tickets whose declaration the test supplies.
 *
 * @extends Table<Model|null>
 */
final class TicketProbeTable extends Table
{
    use DeclaresFromProbe;

    protected string $key = 'probe.tickets';

    protected string $translations = 'tickets';

    protected string $resource = TicketResource::class;
}
