<<<<<<< HEAD
<?php

use function PHPSTORM_META\map;

defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
=======
<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.

>>>>>>> 69401ae1245bbdb12c48b89983a25021cfb87e57
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 * Add DHCP leases
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha31'] = array
(
	"CREATE TABLE `dhcp_leases` (
	`id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
	`device_id` int(11) NOT NULL,
	`ip_address` varchar(15) COLLATE utf8_czech_ci NOT NULL,
	`mac` varchar(20) COLLATE utf8_czech_ci NOT NULL,
	`hostname` varchar(255) COLLATE utf8_czech_ci NOT NULL DEFAULT '''''',
	`start` datetime NOT NULL,
	`end` datetime NOT NULL,
	KEY `ip_address` (`ip_address`),
	KEY `mac` (`mac`),
	KEY `device_id` (`device_id`),
	FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

	"INSERT INTO axo
	SELECT MAX(id) + 1, 'Dhcp_leases_Controller', 'dhcp_leases', 'DHCP leases' FROM axo",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
	VALUES ('38', 'Dhcp_leases_Controller', 'dhcp_leases');",
);
