<?php

$data = [
    "Dhcp4" => [
        "valid-lifetime" => 500,
        "renew-timer" => 100,
        "rebind-timer" => 250,

        "interfaces-config" => [
            "interfaces" => ["*"]
        ],

        "control-socket" => [
            "socket-type" => "unix",
            "socket-name" => "/tmp/kea-dhcp4-ctrl.sock"
        ],

        "expired-leases-processing" => [
            "reclaim-timer-wait-time" => 3,
            "flush-reclaimed-timer-wait-time" => 0,
            "hold-reclaimed-time" => 3600,
            "max-reclaim-leases" => 100,
            "max-reclaim-time" => 50,
            "unwarned-reclaim-cycles" => 10
        ],

        "host-reservation-identifiers" => [
            "hw-address",
            "duid"
        ],

        "subnet4" => [],
    ],

    "Logging" => [
        "loggers" => [
            [
                "name" => "kea-dhcp4",
                "output_options" => [
                    [
                        "output" => "/usr/local/var/log/kea-dhcp4.log"
                    ]
                ],
                "severity" => "INFO",
                "debuglevel" => 1
            ]
        ]
    ]
];

if (Settings::get('kea_database'))
{
    $databases = ["hosts-database", "lease-database"];

    foreach ($databases as $database)
    {
        $data["Dhcp4"][$database] = [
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
    $subnet = [
        "subnet" => $dhcp_server->cidr,
        "pools" => [],
        "id" => $dhcp_server->id,
        "option-data" => []
    ];

    foreach ($dhcp_server->ranges as $range)
    {
        $subnet["pools"][] = [
            "pool" => "$range->start - $range->end"
        ];
    }

    $subnet["option-data"][] = [
        "name" => "routers",
        "data" => $dhcp_server->gateway,
    ];

    $subnet["option-data"][] = [
        "name" => "domain-name-servers",
        "data" => implode(',', $dhcp_server->dns_servers)
    ];

    $data["Dhcp4"]["subnet4"][] = $subnet;
}

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

?>
