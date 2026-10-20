<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DnsRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DnsRecord extends Model
{
    /** @use HasFactory<DnsRecordFactory> */
    use HasFactory;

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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dns_zone_id' => 'integer',
        ];
    }
}
