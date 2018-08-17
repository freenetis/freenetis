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
$upgrade_sql['1.2.0~alpha12'] = array
(
        "CREATE VIEW `dhcp_leases` AS

            SELECT TRIM(TRAILING '.' FROM `l4`.`hostname`) as `hostname`, HEX(`l4`.`hwaddr`) as `mac`, INET_NTOA(`l4`.`address`) as `ipv4`,
             `l4`.`expire` as `expire_time_ipv4`, `l6`.`address` as `ipv6`, `l6`.`expire` as `expire_time_ipv6`, `l6`.`prefix_len`, `fs`.`name` as `subnet`, `fs`.`id` as `subnet_id`
            FROM `kea_db`.`lease4` as `l4`
            JOIN `kea_db`.`lease6` as `l6` ON TRIM(TRAILING '.' FROM `l6`.`hostname`) = TRIM(TRAILING '.' FROM `l4`.`hostname`) OR `l6`.`hwaddr` = `l4`.`hwaddr`  
            JOIN `freenetis`.`subnets` as `fs` ON `fs`.`id` = `l6`.`subnet_id`

            UNION

            SELECT DISTINCT TRIM(TRAILING '.' FROM `l4`.`hostname`) as `hostname`, HEX(`l4`.`hwaddr`) as `mac`, INET_NTOA(`l4`.`address`) as `ipv4`, `l4`.`expire` as `expire_time_ipv4`,
             '' as `ipv6`, '' as `expire_time_ipv6`, '' as `prefix_len`, `fs`.`name` as `subnet`, `fs`.`id` as `subnet_id`
            FROM `kea_db`.`lease4` as `l4` JOIN `freenetis`.`subnets` as `fs` ON `fs`.`id` = `l4`.`subnet_id`
            WHERE `l4`.`address` NOT IN
                  ( SELECT TRIM(TRAILING '.' FROM `l4`.`address`) as `address` FROM `kea_db`.`lease4` as `l4`
                    JOIN `kea_db`.`lease6` as `l6` ON (TRIM(TRAILING '.' FROM `l6`.`hostname`) = TRIM(TRAILING '.' FROM `l4`.`hostname`) OR `l6`.`hwaddr` = `l4`.`hwaddr`) )

            UNION

            SELECT DISTINCT TRIM(TRAILING '.' FROM `l6`.`hostname`) as `hostname`, HEX(`l6`.`hwaddr`) as `mac`, '' as `ipv4`, '' as `expire_time_ipv4`,
            `l6`.`address` as `ipv6`, `l6`.`expire` as `expire_time_ipv6`, `l6`.`prefix_len`, `fs`.`name` as `subnet`, `fs`.`id` as `subnet_id`
            FROM `kea_db`.`lease6` as `l6` JOIN `freenetis`.`subnets` as `fs` ON `fs`.`id` = `l6`.`subnet_id`
            WHERE `l6`.`address`  NOT IN
                  ( SELECT TRIM(TRAILING '.' FROM `l6`.`address`) as `address`
                    FROM `kea_db`.`lease6` as `l6`
                    JOIN `kea_db`.`lease4` as `l4` ON (TRIM(TRAILING '.' FROM `l6`.`hostname`) = TRIM(TRAILING '.' FROM `l4`.`hostname`) OR `l6`.`hwaddr` = `l4`.`hwaddr`) );",
    
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Dhcp_leases_Controller', 'dhcp_lease', 'Dhcp lease' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Dhcp_leases_Controller', 'dhcp_lease');"
	
); // end of $upgrade_sql['1.2.0~alpha9']