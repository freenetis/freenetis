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
 * Added column for price to services without vat
 * 
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha17'] = array
(
	"ALTER TABLE `phone_invoice_users`
		ADD `services_no_tax_price` FLOAT NOT NULL AFTER `services_tax`;"
	
); // end of $upgrade_sql['1.2.0~alpha17']