<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables\Fixtures;

use App\Http\Resources\IpAddressResource;
use App\Http\Tables\Schema\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A listing of addresses whose declaration the test supplies.
 *
 * @extends Table<Model|null>
 */
final class AddressProbeTable extends Table
{
    use DeclaresFromProbe;

    protected string $key = 'probe.ip_addresses';

    protected string $translations = 'ip_addresses';

    protected string $resource = IpAddressResource::class;

    protected array $defaultSort = ['ip_address', 'id'];
}
