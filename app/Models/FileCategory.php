<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\FileCategoryKind;
use Database\Factories\FileCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileCategory extends Model
{
    /** @use HasFactory<FileCategoryFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'file_categories';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'type',
        'file_category_id',
        'created',
        'creator_id',
        'edited',
    ];

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<FileCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(FileCategory::class, 'file_category_id');
    }

    /** @return HasMany<FileCategory, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(FileCategory::class);
    }

    /** @return HasMany<File, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => FileCategoryKind::class,
            'file_category_id' => 'integer',
            'created' => 'datetime',
            'creator_id' => 'integer',
            'edited' => 'datetime',
        ];
    }
}
