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

    /** The group the types of a member belong to. */
    public const int MEMBER_TYPES = 1;

    public const int CONTACT_TYPES = 4;

    public const string FEE_TYPES = 'Fees types';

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
