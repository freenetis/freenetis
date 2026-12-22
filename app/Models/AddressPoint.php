<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Addresses\HouseNumber;
use App\Models\Concerns\Archives;
use App\Models\Contracts\Archivable;
use Database\Factories\AddressPointFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AddressPoint extends Model implements Archivable
{
    /** @use HasFactory<AddressPointFactory> */
    use Archives, HasFactory;

    protected $table = 'address_points';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'country_id',
        'town_id',
        'street_id',
        'street_number',
        'gps',
    ];

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Street, $this> */
    public function street(): BelongsTo
    {
        return $this->belongsTo(Street::class);
    }

    /** @return BelongsTo<Town, $this> */
    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** @return HasMany<Key, $this> */
    public function keys(): HasMany
    {
        return $this->hasMany(Key::class);
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /** @return HasMany<MembersDomicile, $this> */
    public function membersDomiciles(): HasMany
    {
        return $this->hasMany(MembersDomicile::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return BelongsToMany<Contact, $this> */
    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'address_points_contacts')
            ->withPivot('comment');
    }

    /** @return BelongsToMany<File, $this> */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'address_points_files');
    }

    /** The numbers are compared as tidied: the old version stored `č.p. 12` beside `12`. */
    public function isAt(int $country, int $town, ?int $street, ?string $number): bool
    {
        return $this->country_id === $country && $this->town_id === $town && $this->street_id === $street
            && HouseNumber::tidy((string) $this->street_number) === HouseNumber::tidy((string) $number);
    }

    /**
     * Reads the point's coordinates as two numbers beside the row.
     *
     * `gps` is a PostGIS `geometry(Point, 4326)`; no cast turns that into a
     * pair of floats, so they are selected with the row instead. X is the
     * longitude — that is what SRID 4326 means by it, and the import swaps
     * the axes of the old version's `POINT(latitude, longitude)` on the way
     * in — so the latitude is Y. Without this scope both are absent.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function withCoordinates(Builder $query): Builder
    {
        return $query->addSelect([
            'address_points.*',
            DB::raw('ST_Y(address_points.gps::geometry) AS latitude'),
            DB::raw('ST_X(address_points.gps::geometry) AS longitude'),
        ]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'country_id' => 'integer',
            'town_id' => 'integer',
            'street_id' => 'integer',
        ];
    }
}
