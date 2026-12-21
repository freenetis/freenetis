<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\IpAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IpAddress extends Model
{
    /** @use HasFactory<IpAddressFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'ip_addresses';

    /** @var list<string> */
    protected $fillable = [
        'iface_id',
        'subnet_id',
        'speed_group_id',
        'speed_class_id',
        'member_id',
        'ip_address',
        'dhcp',
        'gateway',
        'service',
        'dns',
    ];

    /**
     * The addresses of a member are their own and those on the devices of their users.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function ofMember(Builder $query, Member $member): Builder
    {
        return $query->where(fn (Builder $either): Builder => $either
            ->where('ip_addresses.member_id', $member->id)
            ->orWhereHas(
                'iface.device.user',
                fn (Builder $user): Builder => $user->where('users.member_id', $member->id),
            ));
    }

    /** @return BelongsTo<Iface, $this> */
    public function iface(): BelongsTo
    {
        return $this->belongsTo(Iface::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<SpeedClass, $this> */
    public function speedClass(): BelongsTo
    {
        return $this->belongsTo(SpeedClass::class);
    }

    /** @return BelongsTo<SpeedGroup, $this> */
    public function speedGroup(): BelongsTo
    {
        return $this->belongsTo(SpeedGroup::class);
    }

    /** @return BelongsTo<Subnet, $this> */
    public function subnet(): BelongsTo
    {
        return $this->belongsTo(Subnet::class);
    }

    /** @return HasMany<DnsZone, $this> */
    public function dnsZones(): HasMany
    {
        return $this->hasMany(DnsZone::class);
    }

    /** @return BelongsToMany<DnsZone, $this> */
    public function mappedDnsZones(): BelongsToMany
    {
        return $this->belongsToMany(DnsZone::class, 'dns_zones_map');
    }

    /** @return BelongsToMany<Message, $this, MessageIpAddress> */
    public function messages(): BelongsToMany
    {
        return $this->belongsToMany(Message::class, 'messages_ip_addresses')
            ->using(MessageIpAddress::class)
            ->withPivot('user_id', 'comment', 'datetime');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'iface_id' => 'integer',
            'subnet_id' => 'integer',
            'speed_group_id' => 'integer',
            'speed_class_id' => 'integer',
            'member_id' => 'integer',
            'dhcp' => 'boolean',
            'gateway' => 'boolean',
            'service' => 'boolean',
            'dns' => 'boolean',
        ];
    }
}
