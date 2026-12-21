<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\CloudFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cloud extends Model
{
    /** @use HasFactory<CloudFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'clouds';

    /** @var list<string> */
    protected $fillable = [
        'name',
    ];

    /** @return BelongsToMany<Subnet, $this> */
    public function subnets(): BelongsToMany
    {
        return $this->belongsToMany(Subnet::class, 'clouds_subnets');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clouds_users');
    }
}
