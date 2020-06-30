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
 * Changes for implementing notifications service.
 *
 */
$upgrade_sql['1.2.0~alpha20'] = array
(
    "ALTER TABLE `api_accounts` ADD `user_id` INT(11) NULL DEFAULT NULL AFTER `allowed_paths`;",

    "CREATE TABLE `api_account_devices` (
        `id` int(11) NOT NULL,
        `api_account_id` int(11) NOT NULL,
        `token` text COLLATE utf8_czech_ci NOT NULL,
        `enabled` int(2) NOT NULL DEFAULT '1',
        `notification_enabled` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_new` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_edit` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_comment` int(2) NOT NULL DEFAULT '1',
        `notification_ticket_own` int(2) NOT NULL DEFAULT '1',
        `notification_monitoring_online` int(2) NOT NULL DEFAULT '1',
        `notification_monitoring_offline` int(2) NOT NULL DEFAULT '1',
        `last_change` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "ALTER TABLE `api_account_devices`
        ADD PRIMARY KEY (`id`),
        ADD KEY `api_account_id` (`api_account_id`);",
    "ALTER TABLE `api_account_devices`
        MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;",
    "ALTER TABLE `api_account_devices`
        ADD CONSTRAINT `api_account_devices_ibfk_1` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts` (`id`);",
          
    // change ticket phone type
    //change duration
);
