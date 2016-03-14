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
 * Added start and end date to invoice items.
 * Added flag for grouped members fees.
 * Added flag for members fees with date.
 * Added internet fee type ID to config.
 * Added VPN fee type ID to config.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha27'] = array
(
	"ALTER TABLE `invoice_items`
		ADD `start_date` DATE NULL DEFAULT NULL AFTER `order_id`,
		ADD `end_date` DATE NULL DEFAULT NULL AFTER `start_date`;",

	"ALTER TABLE `invoice_items` ADD INDEX (`start_date`);",

	"ALTER TABLE `invoice_items` ADD INDEX (`end_date`);",

	"UPDATE invoice_items ii, members_fees mf, fees f
		SET
			start_date = STR_TO_DATE(CONCAT(SUBSTR(ii.name, CHAR_LENGTH(f.name)+3, CHAR_LENGTH(ii.name)-CHAR_LENGTH(f.name)-3), '/1'), '%Y/%m/%d'),
			end_date = LAST_DAY(STR_TO_DATE(CONCAT(SUBSTR(ii.name, CHAR_LENGTH(f.name)+3, CHAR_LENGTH(ii.name)-CHAR_LENGTH(f.name)-3), '/1'), '%Y/%m/%d'))
		WHERE
			ii.members_fee_id = mf.id AND
			mf.fee_id = f.id AND
			SUBSTR(ii.name, 1, CHAR_LENGTH(f.name)) LIKE f.name AND
			SUBSTR(ii.name, CHAR_LENGTH(f.name) + 1, 2) LIKE ' (' AND SUBSTR(ii.name, -1) LIKE ')'",

	"UPDATE invoice_items ii, members_fees mf
		SET ii.start_date = mf.activation_date
		WHERE ii.members_fee_id = mf.id AND mf.activation_date > ii.start_date",

	"UPDATE invoice_items ii, members_fees mf
		SET ii.end_date = mf.deactivation_date
		WHERE ii.members_fee_id = mf.id AND mf.deactivation_date < ii.end_date",

	"ALTER TABLE `members_fees`
		ADD `invoicing_grouped` BOOLEAN NULL DEFAULT NULL AFTER `invoicing_type` ,
		ADD `invoicing_with_date` BOOLEAN NULL DEFAULT NULL AFTER `invoicing_grouped`",

	"UPDATE members_fees
		SET invoicing_grouped = 0, invoicing_with_date = 1
		WHERE invoicing = 1",

	"INSERT INTO config
		SELECT 'fee_type_internet', et.id
		FROM enum_types et
		WHERE type_id = 6 AND value = 'internet' AND read_only = 1",

	"INSERT INTO config
		SELECT 'fee_type_vpn', et.id
		FROM enum_types et
		WHERE type_id = 6 AND value = 'VPN' AND read_only = 1"
); // end of $upgrade_sql['1.2.0~alpha27']