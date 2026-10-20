<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MembersWhitelistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembersWhitelist extends Model
{
    /** @use HasFactory<MembersWhitelistFactory> */
    use HasFactory;

    protected $table = 'members_whitelists';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'permanent',
        'since',
        'until',
        'comment',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'permanent' => 'boolean',
            'since' => 'date',
            'until' => 'date',
            'user_id' => 'integer',
        ];
    }
}
