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
 * API
 *
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha48'] = array
(
	"CREATE TABLE `api_accounts` (
		`id` int(11) NOT NULL,
		`username` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`token` char(32) COLLATE utf8_czech_ci NOT NULL,
		`enabled` tinyint(4) NOT NULL DEFAULT '1',
		`readonly` tinyint(4) NOT NULL DEFAULT '0',
		`allowed_paths` text COLLATE utf8_czech_ci NOT NULL,
		`user_id` int(11) DEFAULT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	  
	  "ALTER TABLE `api_accounts`
		ADD PRIMARY KEY (`id`),
		ADD UNIQUE KEY `username_uk` (`username`);",

	  "ALTER TABLE `api_accounts`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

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
	  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

	  "ALTER TABLE `api_account_devices`
	  ADD CONSTRAINT `api_account_devices_ibfk_1` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts` (`id`);",

	  "CREATE TABLE `api_account_logs` (
		`id` int(11) NOT NULL,
		`api_account_id` int(11) NOT NULL,
		`type` int(11) NOT NULL,
		`date` datetime NOT NULL,
		`description` text COLLATE utf8_czech_ci,
		`responsible_user_id` int(11) DEFAULT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

	  "ALTER TABLE `api_account_logs`
	  ADD PRIMARY KEY (`id`),
	  ADD KEY `api_account_id_idx` (`api_account_id`),
	  ADD KEY `type_idx` (`type`),
	  ADD KEY `date_idx` (`date`),
	  ADD KEY `responsible_user_id_idx` (`responsible_user_id`);",

	  "ALTER TABLE `api_account_logs`
	  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

	  "ALTER TABLE `api_account_logs`
	  ADD CONSTRAINT `api_account_id_fk` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts` (`id`) ON DELETE CASCADE,
	  ADD CONSTRAINT `responsible_user_id_fk` FOREIGN KEY (`responsible_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;",

	  "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
	  (38, 'Api_Controller', 'account'),
	  (38, 'Api_Controller', 'account_log'),
	  (38, 'Api_Controller', 'account_token');",

	"INSERT INTO `axo` (SELECT MAX(id)+1, 'Api_Controller', 'account', 'API account management' FROM axo)",
	"INSERT INTO `axo` (SELECT MAX(id)+1, 'Api_Controller', 'account_token', 'API account token management' FROM axo)",
	"INSERT INTO `axo` (SELECT MAX(id)+1, 'Api_Controller', 'account_log', 'API account logs' FROM axo)",
	"INSERT INTO `axo_sections` (SELECT MAX(id)+1, 'Api_Controller', 'API management' FROM axo_sections)"
); // end of $upgrade_sql['1.2.0~alpha48']
