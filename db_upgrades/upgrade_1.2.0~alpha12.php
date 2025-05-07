<?php defined('SYSPATH') or die('No direct script access.');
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
 * Add automatic generating of DNS records
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha12'] = array
(
	"ALTER TABLE `subnets`
	ADD `zone` VARCHAR(255) NULL DEFAULT NULL AFTER `OSPF_area_id`,
	ADD INDEX (`zone`);",

	"ALTER TABLE `ip_addresses`
	ADD `hostnames` TEXT NULL DEFAULT NULL AFTER `dns`,
	ADD FULLTEXT (`hostnames`);",
);
