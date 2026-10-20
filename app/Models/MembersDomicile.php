<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MembersDomicileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembersDomicile extends Model
{
    /** @use HasFactory<MembersDomicileFactory> */
    use HasFactory;

    protected $table = 'members_domiciles';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'address_point_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'address_point_id' => 'integer',
        ];
    }
}
