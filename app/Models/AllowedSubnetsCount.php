<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AllowedSubnetsCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowedSubnetsCount extends Model
{
    /** @use HasFactory<AllowedSubnetsCountFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'allowed_subnets_counts';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'count',
    ];

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'count' => 'integer',
        ];
    }
}
