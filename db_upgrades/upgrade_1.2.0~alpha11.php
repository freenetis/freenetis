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
$upgrade_sql['1.2.0~alpha11'] = array
(
        "CREATE VIEW `access_logs` AS
        SELECT `member_id`, 'WINDOWS' as `type` , `userName` as `user_name`, `computerName` as `computer_name`, `ipv4`, `ipv6`, `ipv6_2`, `windows_logging`.`logs`.`LogIn` as `log_in`, `LogOut` as `log_out` 
        FROM `windows_logging`.`logs`
        JOIN `freenetis`.`users` ON (`freenetis`.`users`.`login` = `windows_logging`.`logs`.`userName`)

        UNION

        SELECT `member_id`, 'RADIUS' as `type`, `username` as `user_name`, '' as `computer_name`, `nasipaddress` as `ipv4`,'' AS `ipv6`,'' AS `ipv6_2`, `acctstarttime` as `log_in`, `acctstoptime` as `log_out` 
        FROM `radius`.`radacct`
   
        JOIN `freenetis`.`users` ON (`freenetis`.`users`.`login` = `radius`.`radacct`.`username`)",
    
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Access_logs_Controller', 'access_log', 'Access log' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Access_logs_Controller', 'access_log');"
	
); // end of $upgrade_sql['1.2.0~alpha9']