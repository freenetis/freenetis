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


$upgrade_sql['1.2.0~alpha14'] = array
(
	"ALTER TABLE `contracts`
		ADD `auto_switch_to_indefinite` BOOLEAN NOT NULL DEFAULT FALSE ;",
	
	"UPDATE contracts c, members m
	SET c.auto_switch_to_indefinite = 1
	WHERE c.member_id = m.id AND c.duration > 0 AND end_date > CURDATE()"
); // end of $upgrade_sql['1.2.0~alpha14']