<?php

class Ssh_ubiquiti extends Ssh
{
    /**
     * Constructor
     */
    public function __construct ( $host, $user, $pass, $port = 22) 
    {
        parent::__construct($host, $user, $pass, $port);
    }

    /**
     * Check, if device is reachable
     */
    public function is_reachable()
    {
        return $this->is_connected();
    }

    /**
     * Get connected devices
     */
    public function get_connected()
    {
        // Get result
        $data = $this->cmd('wstalist', true);

        // Parse data
        $data = json_decode($data);

        $result = [];
 
        $secs_in_day = 3600 * 24;

        foreach($data as $row)
        {
            $result[] = (object) array
            (
                'ap' => (object) array
                (
                    'name' => $row->name,
                    'output_power' => $row->tx_power,
                    'link' => (object) array
                    (
                        'tx'    => $row->tx,
                        'rx'    => $row->rx,
                        'ip_address' => $row->lastip,
                        'signal'    => $row->signal,
                        'noise_floor' => $row->noisefloor,
                        'distance'      => $row->distance,
                        'uptime' => $row->uptime ? ((int)($row->uptime / $secs_in_day) . "d " . date('H:i:s', $row->uptime)) : null,
                    ),
                    'mac' => $row->mac,
                    'stats' => (object) array
                    (
                        'rx_bytes' => $row->stats->rx_bytes,
                        'rx_packets' => $row->stats->rx_packets,
                        'rx_pps'    => $row->stats->rx_pps,
                        'tx_bytes' => $row->stats->tx_bytes,
                        'tx_packets' => $row->stats->tx_packets,
                        'tx_pps'    => $row->stats->tx_pps,
                    ),
                    'airmax' => (object) array
                    (
                        'downlink_capacity' => network::size($row->airmax->downlink_capacity),
                        'uplink_capacity' => network::size($row->airmax->uplink_capacity)
                    )
                ),
                'remote' => (object) array
                (
                    'name' => $row->remote->hostname,
                    'platform' => $row->remote->platform,
                    'firmware' => $row->remote->version,
                    'cpuload' => $row->remote->cpuload,
                    'temperature' => $row->remote->temperature,
                    'total_ram' => network::size($row->remote->totalram),
                    'free_ram'  => network::size($row->remote->freeram),
                    'net_role'  => $row->remote->netrole,
                    'mode'      => $row->remote->mode,
                    'tx_throughput' => $row->remote->tx_throughput,
                    'rx_throughput' => $row->remote->rx_throughput,
                    'uptime'    => $row->remote->uptime ? ((int)($row->remote->uptime / $secs_in_day) . "d " . date('H:i:s', $row->remote->uptime)) : null,
                    'signal'    => $row->remote->signal,
                    'noise_floor' => $row->remote->noisefloor,
                    'output_power' => $row->remote->tx_power,
                    'distance'      => $row->remote->distance,
                    'ip_addresses' => $row->remote->ipaddr,
                    'stats' => (object) array
                    (
                        'tx_bytes' => network::size($row->remote->tx_bytes),
                        'rx_bytes' => network::size($row->remote->rx_bytes)
                    ),
                    'ethernet_list' => $row->remote->ethlist,
                )
            );
        }

        return $result;
    }
}