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
 * Added start identity card number and birth certificate number
 *
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha28'] = array
(
	"ALTER TABLE `members`
		ADD `identity_card_number` VARCHAR( 30 ) NOT NULL AFTER `vat_organization_identifier` ,
		ADD `birth_certificate_number` VARCHAR( 30 ) NOT NULL AFTER `identity_card_number` "
); // end of $upgrade_sql['1.2.0~alpha28']