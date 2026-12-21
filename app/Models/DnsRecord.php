<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DnsRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DnsRecord extends Model
{
    /** @use HasFactory<DnsRecordFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'dns_records';

    /** @var list<string> */
    protected $fillable = [
        'dns_zone_id',
        'name',
        'ttl',
        'type',
        'value',
        'param',
    ];

    /** @return BelongsTo<DnsZone, $this> */
    public function dnsZone(): BelongsTo
    {
        return $this->belongsTo(DnsZone::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dns_zone_id' => 'integer',
        ];
    }
}
