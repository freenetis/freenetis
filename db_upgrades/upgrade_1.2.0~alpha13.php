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


$upgrade_sql['1.2.0~alpha13'] = array
(
	"ALTER TABLE `members`
	ADD `order_number` VARCHAR (255) NOT NULL AFTER `id`;",
	
	"UPDATE members m, contracts c
	SET m.order_number = c.order_number
	WHERE m.contract_id = c.id",
	
	"ALTER TABLE `contracts`
	DROP `order_number`;",
	
	"ALTER TABLE `contracts`
	ADD `member_id` INT (11) NOT NULL AFTER `id`;",
	
	"UPDATE contracts c,
	(
		SELECT m.id AS member_id, m.contract_id
		FROM members m
		WHERE m.contract_id IS NOT NULL
	) m
	SET c.member_id = m.member_id
	WHERE c.id = m.contract_id",
	
	"ALTER TABLE `contracts`
	ADD INDEX (`member_id`);",
	
	"ALTER TABLE `contracts`
	ADD FOREIGN KEY (`member_id`)
	REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"ALTER TABLE `members`
	DROP `contract_id`;"
); // end of $upgrade_sql['1.2.0~alpha13']