<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EnumTypeNameFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnumTypeName extends Model
{
    /** @use HasFactory<EnumTypeNameFactory> */
    use HasFactory;

    protected $table = 'enum_type_names';

    /** @var list<string> */
    protected $fillable = [
        'type_name',
    ];

    /** @return HasMany<EnumType, $this> */
    public function enumTypes(): HasMany
    {
        return $this->hasMany(EnumType::class, 'type_id');
    }
}
