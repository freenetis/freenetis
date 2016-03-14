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
 * Added column for phone_invoice_user in invoice_items to identify of items from phone invoice
 * 
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha19'] = array
(
	"ALTER TABLE `invoice_items`
		ADD `phone_invoice_user_id` INT(11) NULL DEFAULT NULL AFTER `members_fee_id`;",
	
	"ALTER TABLE `invoice_items`
		ADD INDEX (`phone_invoice_user_id`);",
	
	"ALTER TABLE `invoice_items`
		ADD FOREIGN KEY (`phone_invoice_user_id`)
		REFERENCES `phone_invoice_users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;"
	
); // end of $upgrade_sql['1.2.0~alpha19']