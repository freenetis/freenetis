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


$upgrade_sql['1.2.0~alpha12'] = array
(
	"ALTER TABLE `contracts`
		CHANGE `number` `number`
			VARCHAR (255)
			CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	
	"ALTER TABLE `contracts`
		ADD UNIQUE (`order_number`);",
	
	"ALTER TABLE `contracts`
		ADD `start_date` DATE NOT NULL,
		ADD `end_date` DATE NOT NULL ,
		ADD `duration` INT( 11 ) NOT NULL;",
	
	"UPDATE contracts c,
	(
		SELECT
			m.contract_id,
			mf.activation_date AS start_date,
			mf.deactivation_date AS end_date,
			IF(mf.deactivation_date <> '2033-12-31', TIMESTAMPDIFF(MONTH, mf.activation_date, mf.deactivation_date) + 1, 0) AS duration
		FROM members_fees mf
		JOIN members m ON mf.member_id = m.id
		GROUP BY mf.member_id
	) m
	SET
		c.start_date = m.start_date,
		c.end_date = m.end_date,
		c.duration = m.duration
	WHERE m.contract_id = c.id",
	
	"ALTER TABLE `invoices`
		CHANGE `note` `note`
			TEXT CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL"
); // end of $upgrade_sql['1.2.0~alpha12']