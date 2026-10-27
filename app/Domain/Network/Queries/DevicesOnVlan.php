<?php

declare(strict_types=1);

namespace App\Domain\Network\Queries;

use App\Models\Vlan;
use App\Support\StringKeys;
use Illuminate\Support\Facades\DB;

/**
 * Zařízení, která mají na VLANu rozhraní — `Vlan_Model::get_devices_of_vlan`
 * staré verze: počet portů na VLANu s jejich jmény a jedna IP adresa
 * zařízení.
 *
 * Stará verze bere „nějakou" adresu přes `GROUP BY` nad neagregovaným
 * sloupcem, což MySQL dovolí a Postgres ne. Tady je to adresa nejnižší —
 * podle ní stará verze stejně řadí (`INET_ATON`), a zařízení bez adresy
 * jdou jako v MySQL první.
 */
final class DevicesOnVlan
{
    /** `Iface_Model::TYPE_PORT` */
    private const int PORT = 3;

    private const string QUERY = <<<'SQL'
        SELECT d.id, d.name,
               COALESCE(p.ports_count, 0) AS ports_count, p.ports,
               host(ip.ip_address) AS ip_address, ip.id AS ip_address_id
        FROM devices d
        LEFT JOIN LATERAL (
            SELECT COUNT(*) AS ports_count,
                   string_agg(
                       CASE WHEN i.number IS NOT NULL THEN CONCAT(CAST(? AS text), i.number) ELSE i.name END,
                       ', ' || chr(10) ORDER BY i.number
                   ) AS ports
            FROM ifaces i
            JOIN ifaces_vlans iv ON iv.iface_id = i.id
            WHERE i.device_id = d.id AND i.type = ? AND iv.vlan_id = ? AND i.deleted_at IS NULL
        ) p ON true
        LEFT JOIN LATERAL (
            SELECT a.id, a.ip_address
            FROM ip_addresses a
            JOIN ifaces i ON i.id = a.iface_id
            WHERE i.device_id = d.id AND i.deleted_at IS NULL
            ORDER BY a.ip_address
            LIMIT 1
        ) ip ON true
        WHERE d.deleted_at IS NULL
          AND EXISTS (
              SELECT 1
              FROM ifaces i
              JOIN ifaces_vlans iv ON iv.iface_id = i.id
              WHERE i.device_id = d.id AND iv.vlan_id = ? AND i.deleted_at IS NULL
          )
        ORDER BY ip.ip_address NULLS FIRST, d.id
        SQL;

    /** @return list<array<string, mixed>> */
    public function of(Vlan $vlan, string $portLabel): array
    {
        $rows = DB::select(self::QUERY, [$portLabel.' ', self::PORT, $vlan->id, $vlan->id]);

        $devices = [];

        foreach ($rows as $row) {
            $devices[] = StringKeys::of(is_object($row) ? get_object_vars($row) : []);
        }

        return $devices;
    }
}
