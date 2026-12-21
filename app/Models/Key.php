<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\KeyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Key extends Model
{
    /** @use HasFactory<KeyFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'keys';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'sequence_id',
        'address_point_id',
        'sequence_number',
        'note',
        'user_id',
        'datetime',
    ];

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<Sequence, $this> */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<KeyBorrowing, $this> */
    public function keyBorrowings(): HasMany
    {
        return $this->hasMany(KeyBorrowing::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence_id' => 'integer',
            'address_point_id' => 'integer',
            'user_id' => 'integer',
            'datetime' => 'datetime',
        ];
    }
}
