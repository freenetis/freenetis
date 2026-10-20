<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AllowedSubnetsCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AllowedSubnetsCount extends Model
{
    /** @use HasFactory<AllowedSubnetsCountFactory> */
    use HasFactory;

    protected $table = 'allowed_subnets_counts';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'count',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'count' => 'integer',
        ];
    }
}
