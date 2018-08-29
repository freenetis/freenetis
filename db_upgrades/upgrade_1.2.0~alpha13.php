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
$upgrade_sql['1.2.0~alpha13'] = array
(
        "DROP TABLE web_filters;",
    
        "ALTER TABLE `web_filters`
          ADD PRIMARY KEY (`id`);",
    
        "ALTER TABLE `web_filters`
          MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;",
    
        "CREATE TABLE `web_filters` (
          `id` int(11) NOT NULL,
          `site` varchar(200) COLLATE utf8_czech_ci NOT NULL,
          `priority` smallint(4) NOT NULL DEFAULT '10',
          `status` tinyint(2) NOT NULL DEFAULT '0'
        );",
    
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Web_filters_Controller', 'web_filter', 'Web filter' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Web_filters_Controller', 'web_filter');",
        
        "DROP VIEW access_logs;",
        "DROP TABLE access_logs;",
    
        "DROP VIEW dhcp_leases;",
        
        "CREATE VIEW `dhcp_leases` AS

            SELECT TRIM(TRAILING '.' FROM `l4`.`hostname`) as `hostname`, HEX(`l4`.`hwaddr`) as `mac`, INET_NTOA(`l4`.`address`) as `ipv4`,
             `l4`.`expire` as `expire_time_ipv4`, `l6`.`address` as `ipv6`, `l6`.`expire` as `expire_time_ipv6`, `l6`.`prefix_len`, `fs`.`name` as `subnet`, `fs`.`id` as `subnet_id`
            FROM `kea_db`.`lease4` as `l4`
             LEFT JOIN `kea_db`.`lease6` as `l6` ON `l6`.`hwaddr` = `l4`.`hwaddr` OR TRIM(TRAILING '.' FROM `l6`.`hostname`) = TRIM(TRAILING '.' FROM `l4`.`hostname`)
             JOIN `freenetis`.`subnets` as `fs` ON `fs`.`id` = `l4`.`subnet_id`


            UNION

            SELECT DISTINCT TRIM(TRAILING '.' FROM `l6`.`hostname`) as `hostname`, HEX(`l6`.`hwaddr`) as `mac`, '' as `ipv4`, '' as `expire_time_ipv4`,
            `l6`.`address` as `ipv6`, `l6`.`expire` as `expire_time_ipv6`, `l6`.`prefix_len`, `fs`.`name` as `subnet`, `fs`.`id` as `subnet_id`
            FROM `kea_db`.`lease6` as `l6` JOIN `freenetis`.`subnets` as `fs` ON `fs`.`id` = `l6`.`subnet_id`
             WHERE `l6`.`address`  NOT IN

            ( SELECT TRIM(TRAILING '.' FROM `l6`.`address`) as `address`
            FROM `kea_db`.`lease6` as `l6`
            JOIN `kea_db`.`lease4` as `l4` ON (`l6`.`hwaddr` = `l4`.`hwaddr` OR TRIM(TRAILING '.' FROM `l6`.`hostname`) = TRIM(TRAILING '.' FROM `l4`.`hostname`) ) ))",
    
        "CREATE TABLE `access_logs` (
          `id` int(11) NOT NULL,
          `radacctid` int(11) DEFAULT NULL,
          `winlog_id` int(11) DEFAULT NULL,
          `member_id` int(11) DEFAULT NULL,
          `type` varchar(25) COLLATE utf8_czech_ci NOT NULL DEFAULT 'RADIUS',
          `user_name` varchar(50) COLLATE utf8_czech_ci DEFAULT NULL,
          `realm` varchar(25) COLLATE utf8_czech_ci DEFAULT NULL,
          `device_name` varchar(100) COLLATE utf8_czech_ci DEFAULT NULL,
          `ipv4` text COLLATE utf8_czech_ci,
          `ipv6` text COLLATE utf8_czech_ci,
          `mac` text COLLATE utf8_czech_ci,
          `log_in` datetime NOT NULL,
          `log_out` datetime DEFAULT NULL
        )",
        
        "ALTER TABLE `access_logs`
          ADD PRIMARY KEY (`id`);",
    
        "ALTER TABLE `access_logs`
          MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;"
	
); // end of $upgrade_sql['1.2.0~alpha13']