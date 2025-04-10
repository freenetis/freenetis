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
 * Update messages to use new format
 *
 * @author Michal Kliment <kliment@freenetis.org>
 */
$upgrade_sql['1.2.0~alpha26'] = array
(
	"UPDATE messages
	SET
		email_text = REPLACE(REPLACE(email_text,'{', '{{ '), '}', ' }}'),
		sms_text = REPLACE(REPLACE(sms_text,'{', '{{ '), '}', ' }}')"

); // end of $upgrade_sql['1.2.0~alpha26']
