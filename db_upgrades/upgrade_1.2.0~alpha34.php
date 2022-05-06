<?php

use function PHPSTORM_META\map;

defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 * Mandatory service IP address
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha34'] = array
(
	"UPDATE ip_addresses SET gateway = 0 WHERE gateway IS NULL;",
	"UPDATE ip_addresses SET dhcp = 0 WHERE dhcp IS NULL;",

	"ALTER TABLE `ip_addresses`
	CHANGE `gateway` `gateway` TINYINT(4) NOT NULL DEFAULT '0',
	CHANGE `dhcp` `dhcp` TINYINT(4) NOT NULL DEFAULT '0';",

	"ALTER TABLE `ip_addresses`
	ADD INDEX(`dhcp`),
	ADD INDEX(`gateway`),
	ADD INDEX(`service`);",

	"ALTER TABLE `devices`
	ADD `service` INT(11) NOT NULL AFTER `comment`,
	ADD INDEX(`service`);",

	"UPDATE devices d
	JOIN
	(
		SELECT
			i.device_id,
			SUBSTRING_INDEX(
				GROUP_CONCAT(
					ip.id
					ORDER BY ip.service DESC, INET_ATON(ip.ip_address)),
				',',
				1
			) AS service
		FROM ifaces i
		JOIN ip_addresses ip ON ip.iface_id = i.id
		GROUP BY i.device_id
	) i ON i.device_id = d.id
	SET d.service = i.service;",

	"UPDATE ip_addresses SET service = 0;",

	"UPDATE ip_addresses
	SET service = 1
	WHERE id IN (SELECT service FROM devices WHERE service > 0);",

	"ALTER TABLE `devices` DROP `service`;",
);
