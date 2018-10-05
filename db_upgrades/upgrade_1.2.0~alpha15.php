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
 * Changed access logs
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha15'] = array
(
    "ALTER TABLE `access_logs` DROP `radacctid`, DROP `winlog_id`;",

    "ALTER TABLE `access_logs`
        CHANGE `type` `type_name` VARCHAR(25)
        CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL DEFAULT 'RADIUS';",

    "ALTER TABLE `access_logs` ADD `type` INT(11) NOT NULL AFTER `member_id`;",

    "UPDATE `access_logs` SET type = 1 WHERE type_name = 'RADIUS'",

    "UPDATE `access_logs` SET type = 2 WHERE type_name = 'WINDOWS'",

    "ALTER TABLE `access_logs` ADD INDEX(`type`);",

    "ALTER TABLE `access_logs` DROP `type_name`;",

    "ALTER TABLE `access_logs`
        CHANGE `user_name` `username` VARCHAR(255)
            CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
        CHANGE `ipv4` `ipv4_address` VARCHAR(15)
            CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
        CHANGE `ipv6` `ipv6_address` VARCHAR(45)
            CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
        CHANGE `mac` `mac_address` VARCHAR(20)
            CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
        CHANGE `log_in` `start_datetime` DATETIME NOT NULL,
        CHANGE `log_out` `end_datetime` DATETIME NULL DEFAULT NULL;",

    "ALTER TABLE `access_logs`
        ADD INDEX(`member_id`),
        ADD INDEX(`username`),
        ADD INDEX(`realm`),
        ADD INDEX(`device_name`),
        ADD INDEX(`ipv4_address`),
        ADD INDEX(`ipv6_address`),
        ADD INDEX(`mac_address`),
        ADD INDEX(`start_datetime`),
        ADD INDEX(`end_datetime`);",

    "DELETE FROM `access_logs` WHERE member_id NOT IN (SELECT id FROM members)",

    "ALTER TABLE `access_logs`
        ADD CONSTRAINT `access_logs_member_id`
        FOREIGN KEY (`member_id`)
        REFERENCES `members`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
); // end of $upgrade_sql['1.2.0~alpha15']
