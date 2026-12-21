<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\FileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class File extends Model
{
    /** @use HasFactory<FileFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $table = 'files';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'comment',
        'file_id',
        'mime',
        'size',
        'hash',
        'path',
        'created',
        'creator_id',
        'edited',
        'file_category_id',
        'email_queue_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<EmailQueue, $this> */
    public function emailQueue(): BelongsTo
    {
        return $this->belongsTo(EmailQueue::class);
    }

    /** @return BelongsTo<FileCategory, $this> */
    public function fileCategory(): BelongsTo
    {
        return $this->belongsTo(FileCategory::class);
    }

    /**
     * After the conversion the link runs from the thumbnail to the original, not
     * the other way round (`App\Legacy\Files\ThumbnailLinks`).
     *
     * @return BelongsTo<File, $this>
     */
    public function original(): BelongsTo
    {
        return $this->belongsTo(File::class, 'file_id');
    }

    /**
     * The conversion flips the pair one to one: at most one thumbnail points at
     * an original.
     *
     * @return HasOne<File, $this>
     */
    public function thumbnail(): HasOne
    {
        return $this->hasOne(File::class);
    }

    /** @return BelongsToMany<AddressPoint, $this> */
    public function addressPoints(): BelongsToMany
    {
        return $this->belongsToMany(AddressPoint::class, 'address_points_files');
    }

    /** @return BelongsToMany<Ticket, $this> */
    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'tickets_files');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_id' => 'integer',
            'size' => 'integer',
            'created' => 'datetime',
            'creator_id' => 'integer',
            'edited' => 'datetime',
            'file_category_id' => 'integer',
            'email_queue_id' => 'integer',
        ];
    }
}
