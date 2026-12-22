<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\SequenceKind;
use Database\Factories\SequenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sequence extends Model
{
    /** @use HasFactory<SequenceFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'sequences';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'name',
        'prefix',
        'starting_value',
        'num_length',
        'active',
        'type',
    ];

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<Key, $this> */
    public function keys(): HasMany
    {
        return $this->hasMany(Key::class);
    }

    /** @return HasMany<Affiliation, $this> */
    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'starting_value' => 'integer',
            'num_length' => 'integer',
            'active' => 'boolean',
            'type' => SequenceKind::class,
        ];
    }
}
