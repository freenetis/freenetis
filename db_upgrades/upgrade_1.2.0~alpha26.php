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
 * Move columns speed_class_id and fee_amount in members fees table
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha26'] = array
(
	"ALTER TABLE `members_fees`
		CHANGE COLUMN speed_class_id speed_class_id INT(11) AFTER `order_id`;",
	
	"ALTER TABLE `members_fees` 
		CHANGE COLUMN fee_amount fee_amount DOUBLE AFTER `deactivation_date`;",
	
	"INSERT INTO `enum_types`(`id`, `type_id`, `value`, `read_only`)
		VALUES (NULL, '6', 'VPN', '1');",
	
	"INSERT INTO fees
		SELECT NULL, 1, 0, m.entrance_date, '2033-12-31', e.id, 'VPN', NULL, 0, NULL, NULL
		FROM enum_types e, members m
		WHERE e.type_id = 6 AND e.value = 'VPN' AND m.id = 1",
	
	"INSERT INTO members_fees
		SELECT
			NULL,
			f.id,
			pg.member_id,
			c.id,
			pg.account_assignment_id,
			pg.order_id,
			NULL,
			pg.id,
			m.entrance_date,
			'2033-12-31',
			f.fee,
			1,
			1,
			1,
			1,
			2,
			''
		FROM
			phone_groups pg
			JOIN members m ON pg.member_id = m.id
			LEFT JOIN
			(
				SELECT c.id, c.member_id
				FROM contracts c
				WHERE c.type = 1 AND c.start_date <= CURDATE() AND c.end_date >= CURDATE()
				GROUP BY c.member_id
			) c ON c.member_id = m.id,
			fees f
			JOIN enum_types e ON f.type_id = e.id
		WHERE pg.type = 2 AND f.name = 'VPN' AND e.type_id = 6 AND e.value = 'VPN'",
	
	"ALTER TABLE `phone_groups`
		DROP `account_assignment_id`,
		DROP `order_id`;",
); // end of $upgrade_sql['1.2.0~alpha26']