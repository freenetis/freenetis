<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ConnectionRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConnectionRequest extends Model
{
    /** @use HasFactory<ConnectionRequestFactory> */
    use HasFactory;

    protected $table = 'connection_requests';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'added_user_id',
        'decided_user_id',
        'state',
        'created_at',
        'decided_at',
        'ip_address',
        'subnet_id',
        'mac_address',
        'device_id',
        'device_type_id',
        'device_template_id',
        'comment',
        'comments_thread_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'added_user_id' => 'integer',
            'decided_user_id' => 'integer',
            'state' => 'integer',
            'created_at' => 'datetime',
            'decided_at' => 'datetime',
            'subnet_id' => 'integer',
            'device_id' => 'integer',
            'device_type_id' => 'integer',
            'device_template_id' => 'integer',
            'comments_thread_id' => 'integer',
        ];
    }
}
