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


$upgrade_sql['1.2.0~alpha11'] = array
(
	"ALTER TABLE `invoices`
		ADD `bank`  VARCHAR (254) NULL DEFAULT NULL AFTER `payment_method`,
		ADD `swift` VARCHAR (254) NULL DEFAULT NULL AFTER `bank`,
		ADD `iban`  VARCHAR (254) NULL DEFAULT NULL AFTER `swift`;"
); // end of $upgrade_sql['1.2.0~alpha11']