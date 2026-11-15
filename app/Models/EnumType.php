<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EnumTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnumType extends Model
{
    /** @use HasFactory<EnumTypeFactory> */
    use HasFactory;

    protected $table = 'enum_types';

    /** @var list<string> */
    protected $fillable = [
        'type_id',
        'value',
        'read_only',
    ];

    /**
     * The translations of this value.
     *
     * The old version keeps its translations in a table rather than in
     * files, because enum values are rows an administrator adds and no
     * language file could know them (`translations.original_term`). As a
     * relation it eager-loads with the value instead of costing a query
     * per row.
     *
     * @return HasMany<Translation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'original_term', 'value');
    }

    /**
     * The value in the reader's language, or the value itself when nobody
     * translated it. Reads the loaded relation, so it costs no query — the
     * caller eager-loads `translations`.
     */
    public function translatedIn(string $locale): string
    {
        $translated = $this->translations->firstWhere('lang', $locale)?->translated_term;

        return is_string($translated) && $translated !== '' ? $translated : (string) $this->value;
    }

    /** @return BelongsTo<EnumTypeName, $this> */
    public function typeName(): BelongsTo
    {
        return $this->belongsTo(EnumTypeName::class, 'type_id');
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'device_type_id');
    }

    /** @return HasMany<DeviceTemplate, $this> */
    public function deviceTemplates(): HasMany
    {
        return $this->hasMany(DeviceTemplate::class);
    }

    /** @return HasMany<Fee, $this> */
    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class, 'type_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type_id' => 'integer',
            'read_only' => 'boolean',
        ];
    }
}
