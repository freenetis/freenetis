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
 * Update DHCP leases
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha18'] = array
(
	"ALTER TABLE `dhcp_leases`
    CHANGE `mac` `mac_address` VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL,
    CHANGE `start` `start` DATETIME NOT NULL,
    CHANGE `end` `end` DATETIME NOT NULL,
    ADD INDEX(`mac_address`),
    ADD INDEX(`start`),
    ADD INDEX(`end`),
    ADD `count` INT(11) NOT NULL DEFAULT '1' AFTER `end`,
    ADD INDEX (`count`),
    DROP INDEX `mac`;",
);

