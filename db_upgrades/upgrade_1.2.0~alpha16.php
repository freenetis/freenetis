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


$upgrade_sql['1.2.0~alpha16'] = array
(
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Invoices_Controller', 'status', 'Status of invoice' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Invoices_Controller', 'status');"
	
); // end of $upgrade_sql['1.2.0~alpha16']