<?php

$data = [
    "Dhcp6" => [
        "mac-sources" => [
            "any"
        ],
        "valid-lifetime" => 500,
        "renew-timer" => 100,
        "rebind-timer" => 250,
        "preferred-lifetime" => 300,

        "interfaces-config" => [
            "interfaces" => ["*"]
        ],

        "control-socket" => [
            "socket-type" => "unix",
            "socket-name" => "/tmp/kea-dhcp6-ctrl.sock"
        ],

        "expired-leases-processing"=> [
             "reclaim-timer-wait-time" => 5,
             "flush-reclaimed-timer-wait-time"=> 2,
             "hold-reclaimed-time"=> 1800,
             "max-reclaim-leases"=> 100,
             "max-reclaim-time"=> 300,
             "unwarned-reclaim-cycles"=> 5
        ],


        "host-reservation-identifiers" => [
            "hw-address",
            "duid"
        ],

        "subnet6" => [],
    ],

    "Logging" => [
        "loggers" => [
            [
                "name" => "kea-dhcp6",
                "output_options" => [
                    [
                        "output" => "/usr/local/var/log/kea-dhcp6.log",
                        "maxsize" => 1048576,
                    ]
                ],
                "severity" => "DEBUG",
                "debuglevel" => 99
            ]
        ]
    ]
];

if (Settings::get('kea_database'))
{
    $databases = ["hosts-database", "lease-database"];

    foreach ($databases as $database)
    {
        $data["Dhcp6"][$database] = [
            "type" => "mysql",
            "name" => Settings::get('kea_database_name'),
            "host" => Settings::get('kea_database_host'),
            "user" => Settings::get('kea_database_user'),
            "password" => Settings::get('kea_database_password'),
        ];
    }
}

foreach ($result->dhcp_servers as $dhcp_server)
{
    $prefix = "2a05:2101:1000:".dechex(ip2long($dhcp_server->network) & ip2long('0.0.255.255'));
    $subnet = [
        "subnet" => $prefix."::/64",
        "interface" => $dhcp_server->interface,
        "pools" => [],
        "id" => $dhcp_server->id,
        "option-data" => []
    ];

    foreach ($dhcp_server->ranges as $range)
    {
        $subnet["pools"][] = [
            "pool" => $prefix."::".dechex(ip2long($range->start) & ~ip2long($dhcp_server->netmask))." - ".$prefix."::".dechex(ip2long($range->end) & ~ip2long($dhcp_server->netmask))
        ];
    }

    $dns_servers = array();
    foreach ($dhcp_server->dns_servers as $dns_server)
    {
        $prefix = "2a05:2101:1000:".dechex(ip2long($dns_server) & ip2long('0.0.255.0'));
        $dns_servers[] = $prefix."::".dechex(ip2long($dns_server) & ~ip2long($dhcp_server->netmask));
    }

    $subnet["option-data"][] = [
        "name" => "domain-name-servers",
        "data" => implode(',', $dns_servers),
    ];

    $data["Dhcp6"]["subnet6"][] = $subnet;
}

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

?>
