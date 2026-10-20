<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use HasFactory;

    protected $table = 'transfers';

    /** @var list<string> */
    protected $fillable = [
        'origin_id',
        'destination_id',
        'previous_transfer_id',
        'member_id',
        'user_id',
        'type',
        'datetime',
        'creation_datetime',
        'text',
        'amount',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origin_id' => 'integer',
            'destination_id' => 'integer',
            'previous_transfer_id' => 'integer',
            'member_id' => 'integer',
            'user_id' => 'integer',
            'type' => 'integer',
            'datetime' => 'datetime',
            'creation_datetime' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }
}
