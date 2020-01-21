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
 *
 *
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha40'] = array
(
    "ALTER TABLE `speed_classes` ADD `d_normal` INT(11) NULL DEFAULT NULL AFTER `d_ceil`;",
	"ALTER TABLE `speed_classes` ADD `u_normal` INT(11) NULL DEFAULT NULL AFTER `u_ceil`;",
	"UPDATE speed_classes SET d_normal = ROUND(d_ceil/2), u_normal = ROUND(u_ceil/2);",
	"ALTER TABLE `speed_classes` CHANGE `d_normal` `d_normal` INT(11) NOT NULL, CHANGE `u_normal` `u_normal` INT(11) NOT NULL;",
	"ALTER TABLE `speed_classes` DROP `aggregation`;"
); // end of $upgrade_sql['1.2.0~alpha38']
