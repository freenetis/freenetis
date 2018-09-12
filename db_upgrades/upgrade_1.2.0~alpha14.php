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
 * Adds Access logs from radius and windows
 * 
 * @author Jakub Juračka <jakub.juracka55@gmail.com>
 */
$upgrade_sql['1.2.0~alpha14'] = array
(
        "INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) 
         VALUES (21, 'Send username and onetime user password', NULL, '<p> Hello, welcome to system Freenetis! </p>\r\n\r\n<p><b>Your login and onetime password for access are: </b><br/></p> \r\n<ul>\r\n<li>Login: <b>{login}</b></li>\r\n<li>Password: <b>{password}</b></li>\r\n</ul>\r\n<p>After the first login you will be prompted to change the password.</p>', NULL, 21, NULL, 0);"
	
); // end of $upgrade_sql['1.2.0~alpha14']