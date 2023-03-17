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
 * Move connection type according to CTO from fee to tariff
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha50'] = array
(
	"ALTER TABLE `fees`
	CHANGE `cto_connection_type` `default_cto_connection_type` TINYINT(4) NULL DEFAULT NULL;",

	"ALTER TABLE `members_fees`
	ADD `cto_connection_type` TINYINT(4) NULL DEFAULT NULL AFTER `speed_class_id`,
	ADD INDEX (`cto_connection_type`);",

	"UPDATE members_fees mf, fees f
	SET mf.cto_connection_type = f.default_cto_connection_type
	WHERE mf.fee_id = f.id;"
); // end of $upgrade_sql['1.2.0~alpha50']
