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
 * Adds number column to phone_roaming_sms_messages
 * Enlarges number column length in phone_thirdparty_pays
 *
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha21'] = array
(
	"ALTER TABLE `phone_roaming_sms_messages` ADD `number` VARCHAR( 20 )
			NOT NULL COMMENT 'Send to' AFTER `price` ",
	
	"ALTER TABLE `phone_thirdparty_pays` CHANGE `number` `number` VARCHAR( 30 )
			CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL COMMENT 'Pay to'",

); // end of $upgrade_sql['1.2.0~alpha21']