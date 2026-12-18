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
 * Upgrade to 1.2.0 is enabled from all 1.1.* versions and from the last
 * developer release of 1.2, which already contains this whole upgrade.
 *
 * Versions 1.1.29 - 1.1.39 are not released yet, they are reserved for
 * fixes released from branch 1.1.x. Such a version must not change the
 * database, otherwise its upgrade must be added to this branch as well.
 *
 * Instances on older developer releases (1.2.0~alpha2 - 1.2.0~alpha34) must
 * upgrade to 1.2.0~alpha35 (tag 1.2.0_alpha35) first.
 */
$upgrade_enabled_only_from['1.2.0'] = array
(
	'1.1.0', '1.1.1', '1.1.2', '1.1.3', '1.1.4', '1.1.5', '1.1.6', '1.1.7',
	'1.1.8', '1.1.9', '1.1.10', '1.1.11', '1.1.12', '1.1.13', '1.1.14', '1.1.15',
	'1.1.16', '1.1.17', '1.1.18', '1.1.19', '1.1.20', '1.1.21', '1.1.22', '1.1.23',
	'1.1.24', '1.1.25', '1.1.26', '1.1.27', '1.1.28', '1.1.29', '1.1.30', '1.1.31',
	'1.1.32', '1.1.33', '1.1.34', '1.1.35', '1.1.36', '1.1.37', '1.1.38', '1.1.39',
	// the last developer release, equal to this upgrade
	'1.2.0~alpha35',
);

/**
 * The last developer release already contains the whole upgrade.
 */
$upgrade_equal_to['1.2.0'] = array
(
	'1.2.0~alpha35',
);

/**
 * This array contains all changes that were made in developer versions of
 * 1.2 version (1.2.0~alpha2 - 1.2.0~alpha35). They were grouped together, in
 * their original order and unchanged, in order to provide easy and fast way
 * how users can upgrade their database from 1.1.* versions (#1329).
 *
 * The queries form one list: an interrupted upgrade continues from the index
 * of the failed query.
 */
$upgrade_sql['1.2.0'] = array_merge
(
	// ---- 1.2.0~alpha2 ----
	/**
	 * This upgrade adds DB tables for DNS servers management and AXO for administrators
	 * to access DNS servers management
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"CREATE TABLE IF NOT EXISTS `dns_records` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`dns_zone_id` int(11) NOT NULL,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`ttl` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`type` varchar(10) COLLATE utf8_czech_ci NOT NULL,
		`value` text COLLATE utf8_czech_ci NOT NULL,
		`param` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		PRIMARY KEY (`id`),
		KEY `zone_id` (`dns_zone_id`)
	) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci AUTO_INCREMENT=1;",
	
	"CREATE TABLE IF NOT EXISTS `dns_zones` (
		`id` int(11) NOT NULL AUTO_INCREMENT,
		`zone` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`fqdn` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`ttl` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`nameserver` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
		`email` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
		`sn` varchar(12) COLLATE utf8_czech_ci NOT NULL,
		`refresh` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`retry` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`expire` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`nx` varchar(30) COLLATE utf8_czech_ci NOT NULL,
		`ip_address_id` int(11) NOT NULL,
		`access_time` datetime DEFAULT NULL,
		PRIMARY KEY (`id`),
		KEY `nameserver` (`nameserver`),
		KEY `ip_address_id` (`ip_address_id`)
	) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci AUTO_INCREMENT=1;",
	
	"CREATE TABLE IF NOT EXISTS `dns_zones_map` (
		`dns_zone_id` int(11) NOT NULL,
		`ip_address_id` int(11) NOT NULL,
		KEY `dns_zone_id` (`dns_zone_id`),
		KEY `ip_address_id` (`ip_address_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `dns_records`
		ADD CONSTRAINT `dns_records_ibfk_1` FOREIGN KEY (`dns_zone_id`) REFERENCES `dns_zones` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `dns_zones`
		ADD CONSTRAINT `dns_zones_ibfk_1` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`);",
	
	"ALTER TABLE `dns_zones_map`
		ADD CONSTRAINT `dns_zones_map_ibfk_2` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`),
		ADD CONSTRAINT `dns_zones_map_ibfk_3` FOREIGN KEY (`dns_zone_id`) REFERENCES `dns_zones` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `ip_addresses` ADD `dns` TINYINT( 4 ) NOT NULL DEFAULT '0' AFTER `service` ,
		ADD INDEX ( `dns` );",
	
	"INSERT INTO `axo_sections` (`id`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Dns_Controller', 'Manages DNS zones' FROM `axo_sections`;",
	
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Dns_Controller', 'zone', 'DNS zone' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Dns_Controller', 'zone');"
),

	// ---- 1.2.0~alpha3 ----
	/**
	 * Copies registration license text to registration form info
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"INSERT INTO `config` (name, value)
		SELECT 'registration_form_info', value
		FROM `config`
		WHERE name LIKE 'registration_license';",
		
),

	// ---- 1.2.0~alpha4 ----
	/**
	 * Copies registration license text to registration form info
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Members_Controller', 'applicants', 'Applicants registration' FROM `axo`;",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Members_Controller', 'applicants');"
		
),

	// ---- 1.2.0~alpha5 ----
	/**
	 * Adds hash column to email_queues table to
	 * store hash for access to e-mail when user is
	 * not logged in
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"ALTER TABLE `email_queues` ADD `hash` VARCHAR( 50 ) NOT NULL "
		
),

	// ---- 1.2.0~alpha6 ----
	/**
	 * Adds tables for API accounts and API accounts audit logging service
	 * and ACL for their managing.
	 * 
	 * @author Ondřej Fibich <ondrej.fibich@gmail.com>
	 */
	array(
	"CREATE TABLE api_accounts (
		id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY ,
		username VARCHAR(50) NOT NULL,
		token CHAR(32) NOT NULL,
		enabled TINYINT NOT NULL DEFAULT '1',
		readonly TINYINT NOT NULL DEFAULT '0',
		allowed_paths TEXT NOT NULL,
		UNIQUE username_uk(username)
	) ENGINE = INNODB CHARACTER SET utf8 COLLATE utf8_czech_ci;",
	
	"CREATE TABLE api_account_logs (
		id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        api_account_id INT(11) NOT NULL,
		type INT NOT NULL,
		date DATETIME NOT NULL,
		description TEXT NULL,
		responsible_user_id INT(11) NULL,
        INDEX api_account_id_idx(api_account_id),
        FOREIGN KEY api_account_id_fk(api_account_id)
            REFERENCES api_accounts(id) ON DELETE CASCADE,
		INDEX type_idx(type),
        INDEX date_idx(date),
        INDEX responsible_user_id_idx(responsible_user_id),
        FOREIGN KEY responsible_user_id_fk(responsible_user_id)
            REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE = InnoDB CHARACTER SET utf8 COLLATE utf8_czech_ci;",
    
	// ACLs
	
	"INSERT INTO axo_sections (id, value, name)
		SELECT MAX(id)+1, 'Api_Controller', 'API management' FROM axo_sections;",
	
	"INSERT INTO axo (id, section_value, value, name)
		SELECT MAX(id)+1, 'Api_Controller', 'account', 'API account management'
		FROM axo;",
	"INSERT INTO axo (id, section_value, value, name)
		SELECT MAX(id)+1, 'Api_Controller', 'account_token',
			'API account token management'
		FROM axo;",
	
	"INSERT INTO axo (id, section_value, value, name)
		SELECT MAX(id)+1, 'Api_Controller', 'account_log', 'API account logs'
		FROM axo;",
	
	"INSERT INTO axo_map (acl_id, section_value, value) VALUES
		(38, 'Api_Controller', 'account'),
		(38, 'Api_Controller', 'account_token'),
		(38, 'Api_Controller', 'account_log');"
	
),

	// ---- 1.2.0~alpha7 ----
	/**
	 * Adds user_id column to members_whitelists tables
	 * for loging who adds/edits members whitelist.
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"ALTER TABLE `members_whitelists` ADD `user_id` INT NULL,
		ADD INDEX ( `user_id` );",

	"ALTER TABLE `members_whitelists` ADD FOREIGN KEY ( `user_id` ) REFERENCES `users` (
		`id`
	) ON DELETE SET NULL ;"
	
),

	// ---- 1.2.0~alpha8 ----
	/**
	 * Adds new type of message for contact verification
	 * and verify flag to contacts table
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"ALTER TABLE `contacts` ADD `verify` TINYINT( 1 ) NOT NULL DEFAULT '0'",

	"INSERT INTO `messages` (`id` , `name` , `text` , `email_text` , `sms_text` , `type` , `self_cancel` , `ignore_whitelist` ) VALUES
	(NULL , 'Verify contact', NULL ,
		'<p>Please, verify your FreenetIS e-mail address contact {contact} by clicking on this link: <a href=\"\{verify_link\}\" target=\"_blank\">\{verify_link\}</a></p>',
		NULL, '20', '0', '1');"
	
),

	// ---- 1.2.0~alpha9 ----
	/**
	 * Adds flag column for indicating onetime password of user
	 * 
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"ALTER TABLE `users` ADD `password_is_onetime` TINYINT( 1 ) NOT NULL AFTER `password_request` ",
	
),

	// ---- 1.2.0~alpha10 ----
	/**
	 * Alters foreign keys in order to allow member delete. Names of foreign keys is
	 * not fixed (auto-creation) thus for some deployments this can cause some
	 * failures.
	 *
	 * @author Ondřej Fibich <ondrej.fibich@gmail.com>
	 */
	array(
	"ALTER TABLE watchers DROP FOREIGN KEY watchers_ibfk_1;",
	"ALTER TABLE watchers ADD CONSTRAINT watchers_ibfk_1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;",

	"ALTER TABLE jobs DROP FOREIGN KEY jobs_ibfk_2;",
	"ALTER TABLE jobs ADD CONSTRAINT jobs_ibfk_2 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;",

	"ALTER TABLE job_reports DROP FOREIGN KEY job_reports_ibfk_1;",
	"ALTER TABLE job_reports ADD CONSTRAINT job_reports_ibfk_1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;",

	"ALTER TABLE requests DROP FOREIGN KEY requests_ibfk_1;",
	"ALTER TABLE requests ADD CONSTRAINT requests_ibfk_1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;",
),

	// ---- 1.2.0~alpha11 ----
	/**
	 * Delete of voip and voip sips and all uses of these functions
	 *
	 * @author Filip Miskarik
	 */
	array(
	/* Drop VoIP tables */
	"DROP TABLE IF EXISTS voip_sips;",
	"DROP TABLE IF EXISTS voip_voicemail_users;",
	/* VoIP config fields */
	"DELETE FROM config WHERE name LIKE 'voip_%';",
	/* Drop member table VoIP columns */
	"ALTER TABLE members DROP voip_billing_limit, DROP voip_billing_type;",
	/* Delete AXO and all related access rights */
	"DELETE FROM axo WHERE section_value = 'VoIP_Controller';",
	"DELETE FROM axo_map WHERE section_value = 'VoIP_Controller';",
	"DELETE FROM axo_sections WHERE value = 'VoIP_Controller';",
),

	// ---- 1.2.0~alpha12 ----
	/**
	 * - Address point contacts.
	 *
	 * @author Filip Miskarik
	 */
	array(
	/* Address points contacts */
	"CREATE TABLE `address_points_contacts` (
	`address_point_id` int(10) NOT NULL,
	`contact_id` int(10) NOT NULL,
	`comment` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `address_points_contacts` ADD PRIMARY KEY (`address_point_id`, `contact_id`) USING BTREE;",

	"ALTER TABLE `address_points_contacts`
		ADD CONSTRAINT `address_points_contacts_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `address_points_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE;",
	/* Comments for contacts */
	"ALTER TABLE `users_contacts` ADD `comment` VARCHAR(255) NULL DEFAULT NULL AFTER `mail_redirection`;",
	/* Access rights for Contact of address point, system admins only */
	"INSERT INTO axo (id, section_value, value, name) SELECT MAX(id)+1, 'Address_points_Controller', 'contact', 'Contact of address point' FROM axo;",
	/* Assigned only to system administator by default */
	"INSERT INTO axo_map (acl_id, section_value, value) VALUES (38, 'Address_points_Controller', 'contact');",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Address_points_contacts_Controller', 'comments');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'User_contacts_Controller', 'comments')",
),

	// ---- 1.2.0~alpha13 ----
	/**
	 * Removes columns from monitor_host table, adds indexes on columns in same table
	 * 
	 * @author Filip Miskarik
	 */
	array(
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL;",
	"ALTER TABLE `monitor_hosts` CHANGE `last_attempt_date` `last_attempt_date` DATETIME on update CURRENT_TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;",
	"ALTER TABLE `monitor_hosts` 
		DROP `latency_current`, 
		DROP `latency_min`,
		DROP `latency_max`, 
		DROP `latency_avg`, 
		DROP `polls_total`, 
		DROP `polls_failed`, 
		DROP `availability`, 
		DROP `priority`;",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state`);",
	"ALTER TABLE `monitor_hosts` ADD INDEX(`state_changed`);"
),

	// ---- 1.2.0~alpha14 ----
	/**
	 * Add gain and azimuth for wireless ifaces
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `ifaces`
	ADD `wireless_antenna_gain` INT(11) NULL DEFAULT NULL AFTER `wireless_antenna`,
	ADD `wireless_antenna_azimuth` INT(11) NULL DEFAULT NULL AFTER `wireless_antenna_gain`;"
),

	// ---- 1.2.0~alpha15 ----
	/**
	 * Add sequences
	 * 
	 * @author Jan Dubina, Michal Kliment
	 */
	array(
	// sequences
	"CREATE TABLE IF NOT EXISTS sequences
	(
		id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		name VARCHAR(100) NOT NULL,
		prefix VARCHAR(20) NOT NULL, 
		starting_value INT(11) NOT NULL DEFAULT '0',
		num_length TINYINT NOT NULL DEFAULT '5',
		active TINYINT(1) NOT NULL DEFAULT '1',
		type TINYINT(4) NOT NULL
	) ENGINE = InnoDB;",
	
	// access rights
	"INSERT INTO axo_sections (id, value, name)
		SELECT MAX(id)+1, 'Sequences_Controller', 'Manages sequences' FROM axo_sections;",

	"INSERT INTO axo (id, section_value, value, name)
		SELECT MAX(id)+1, 'Sequences_Controller', 'sequences', 'Sequences' FROM axo;",

	"INSERT INTO axo_map (acl_id, section_value, value) VALUES
		(38, 'Sequences_Controller', 'sequences');",

	"ALTER TABLE `invoices`
		ADD `sequence_id` INT(11) AFTER `member_id`,
		ADD INDEX(`sequence_id`),
		ADD CONSTRAINT `invoice_sequence`
			FOREIGN KEY (`sequence_id`)
			REFERENCES `sequences`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",

),

	// ---- 1.2.0~alpha16 ----
	/**
	 * Mandatory service IP address
	 *
	 * @author Michal Kliment
	 */
	array(
	
	"UPDATE ip_addresses SET gateway = 0 WHERE gateway IS NULL;",
	"UPDATE ip_addresses SET dhcp = 0 WHERE dhcp IS NULL;",

	"ALTER TABLE `ip_addresses`
	CHANGE `gateway` `gateway` TINYINT(4) NOT NULL DEFAULT '0',
	CHANGE `dhcp` `dhcp` TINYINT(4) NOT NULL DEFAULT '0';",

	"ALTER TABLE `ip_addresses`
	ADD INDEX(`dhcp`),
	ADD INDEX(`gateway`),
	ADD INDEX(`service`);",

	"ALTER TABLE `devices`
	ADD `service` INT(11) NOT NULL AFTER `comment`,
	ADD INDEX(`service`);",

	"UPDATE devices d
	JOIN
	(
		SELECT
			i.device_id,
			SUBSTRING_INDEX(
				GROUP_CONCAT(
					ip.id
					ORDER BY ip.service DESC, INET_ATON(ip.ip_address)),
				',',
				1
			) AS service
		FROM ifaces i
		JOIN ip_addresses ip ON ip.iface_id = i.id
		GROUP BY i.device_id
	) i ON i.device_id = d.id
	SET d.service = i.service;",

	"UPDATE ip_addresses SET service = 0;",

	"UPDATE ip_addresses
	SET service = 1
	WHERE id IN (SELECT service FROM devices WHERE service > 0);",

	"ALTER TABLE `devices` DROP `service`;",
),

	// ---- 1.2.0~alpha17 ----
	/**
	 * Add DHCP leases
	 *
	 * @author Michal Kliment
	 */
	array(
	"CREATE TABLE `dhcp_leases` (
	`id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
	`device_id` int(11) NOT NULL,
	`ip_address` varchar(15) COLLATE utf8_czech_ci NOT NULL,
	`mac` varchar(20) COLLATE utf8_czech_ci NOT NULL,
	`hostname` varchar(255) COLLATE utf8_czech_ci NOT NULL DEFAULT '''''',
	`start` datetime NOT NULL,
	`end` datetime NOT NULL,
	KEY `ip_address` (`ip_address`),
	KEY `mac` (`mac`),
	KEY `device_id` (`device_id`),
	FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

	"INSERT INTO axo
	SELECT MAX(id) + 1, 'Dhcp_leases_Controller', 'dhcp_leases', 'DHCP leases' FROM axo",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
	VALUES ('38', 'Dhcp_leases_Controller', 'dhcp_leases');",
),

	// ---- 1.2.0~alpha18 ----
	/**
	 * Update DHCP leases
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `dhcp_leases`
    CHANGE `mac` `mac_address` VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL,
    CHANGE `start` `start` DATETIME NOT NULL,
    CHANGE `end` `end` DATETIME NOT NULL,
    ADD INDEX(`mac_address`),
    ADD INDEX(`start`),
    ADD INDEX(`end`),
    ADD `count` INT(11) NOT NULL DEFAULT '1' AFTER `end`,
    ADD INDEX (`count`),
    DROP INDEX `mac`;",
),

	// ---- 1.2.0~alpha19 ----
	/**
	 * Alters foreign keys in order to allow member delete. Names of foreign keys is
	 * not fixed (auto-creation) thus for some deployments this can cause some
	 * failures.
	 *
	 */
	array(
        "ALTER TABLE `api_accounts` ADD `notification_token` VARCHAR(255) NULL DEFAULT NULL AFTER `token`;"
),

	// ---- 1.2.0~alpha20 ----
	/**
	 * Creattion of tables for files, file categories, address points photos relation table, foreign keys between tables.
	 * 
	 * @author Filip Miskarik
	 */
	array(
	"CREATE TABLE `files` 
		(
		`id` int(11) NOT NULL,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`comment` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
		`file_id` int(11) DEFAULT NULL,
		`mime` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`size` bigint(20) NOT NULL,
		`hash` binary(20) NOT NULL,
		`path` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`creator_id` int(11) NOT NULL,
		`edited` datetime DEFAULT NULL,
		`file_category_id` int(11) DEFAULT NULL
		) 
		ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `files_permissions` (
		`id` int(11) NOT NULL,
		`file_id` int(11) NOT NULL,
		`aro_group_id` int(11) NOT NULL,
		`edit` tinyint(1) NOT NULL DEFAULT '0'
		)
		ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `file_categories` (
		`id` int(11) NOT NULL,
		`name` varchar(255) COLLATE utf8_czech_ci NOT NULL,
		`type` tinyint(4) NOT NULL,
		`file_category_id` int(11) DEFAULT NULL,
		`created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`creator_id` int(11) DEFAULT NULL,
		`edited` datetime DEFAULT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `file_categories_permissions` (
		`id` int(11) NOT NULL,
		`file_category_id` int(11) NOT NULL,
		`aro_group_id` int(11) NOT NULL,
		`edit` tinyint(1) NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `address_points_files` (
		`address_point_id` int(11) NOT NULL,
		`file_id` int(11) NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `file_categories`
		ADD PRIMARY KEY (`id`),
		ADD KEY `file_category_id` (`file_category_id`),
		ADD KEY `creator_id` (`creator_id`) USING BTREE;",
	
	"ALTER TABLE `files`
		ADD PRIMARY KEY (`id`),
		ADD KEY `creator_id` (`creator_id`),
		ADD KEY `file_category_id` (`file_category_id`);",
	
	"ALTER TABLE `files_permissions`
		ADD PRIMARY KEY (`id`),
		ADD KEY `aro_group_id` (`aro_group_id`),
		ADD KEY `file_id` (`file_id`);",
	
	"ALTER TABLE `file_categories_permissions`
		ADD PRIMARY KEY (`id`),
		ADD KEY `aro_group_id` (`aro_group_id`),
		ADD KEY `file_category_id` (`file_category_id`);",
	
	"ALTER TABLE `address_points_files`
		ADD KEY `file_id` (`file_id`),
		ADD KEY `address_point_id` (`address_point_id`) USING BTREE;",
	
	"ALTER TABLE `files`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `files_permissions`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories_permissions`
		MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `file_categories`
		ADD CONSTRAINT `file_categories_ibfk_1` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `file_categories_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `files_permissions`
		ADD CONSTRAINT `files_permissions_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `files_permissions_ibfk_2` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `files`
		ADD CONSTRAINT `files_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `files_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `file_categories_permissions`
		ADD CONSTRAINT `file_categories_permissions_ibfk_1` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `file_categories_permissions_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `address_points_files`
		ADD CONSTRAINT `address_points_files_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `address_points_files_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE;",

	"ALTER TABLE `files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",

	"INSERT INTO file_categories VALUES	(1, 'email attachments', 1, NULL, DEFAULT, NULL, NULL),
														(2, 'device photos', 2, NULL, DEFAULT, NULL, NULL),
														(3, 'contracts scan', 3, NULL, DEFAULT, NULL, NULL),
														(4, 'contracts', 4, NULL, DEFAULT, NULL, NULL)",
	
	"INSERT INTO file_categories_permissions (file_category_id, aro_group_id, edit) VALUES (1,32,1),(2,32,1),(3,32,1),(4,32,1)",
	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (5, 'image thumbnails', '5', NULL, CURRENT_TIMESTAMP, NULL, NULL);",

	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '5', '32', '');",
	
	"UPDATE `file_categories_permissions` SET `edit` = '1' WHERE `file_categories_permissions`.`id` = 5;",

	"ALTER TABLE `files` ADD UNIQUE (`path`);"
	
),

	// ---- 1.2.0~alpha21 ----
	/**
	 * Move speed class from member to IP address
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `ip_addresses`
	ADD `speed_class_id` INT(11) NULL DEFAULT NULL AFTER `subnet_id`, 
	ADD INDEX (`speed_class_id`);",

	"ALTER TABLE `ip_addresses`
	ADD FOREIGN KEY (`speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"UPDATE ip_addresses ip, ifaces i, devices d, users u, members m
	SET ip.speed_class_id = m.speed_class_id
	WHERE ip.iface_id = i.id AND i.device_id = d.id AND d.user_id = u.id AND u.member_id = m.id;",

	"UPDATE ip_addresses ip, members m
	SET ip.speed_class_id = m.speed_class_id
	WHERE ip.member_id = m.id;",

	"ALTER TABLE `subnets`
	ADD `regular_member_speed_class_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD `applicant_speed_class_id` INT(11) NULL DEFAULT NULL AFTER `regular_member_speed_class_id`,
	ADD INDEX (`regular_member_speed_class_id`),
	ADD INDEX (`applicant_speed_class_id`); ",

	"ALTER TABLE `subnets`
	ADD FOREIGN KEY (`regular_member_speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT,
	ADD FOREIGN KEY (`applicant_speed_class_id`)
	REFERENCES `speed_classes`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"UPDATE subnets s, speed_classes sc
	SET s.regular_member_speed_class_id = sc.id
	WHERE sc.regular_member_default = 1 AND s.qos = 1;",

	"UPDATE subnets s, speed_classes sc
	SET s.applicant_speed_class_id = sc.id
	WHERE sc.applicant_default = 1 AND s.qos = 1;",

	// The FK constraint's actual auto-generated name (e.g. `members_ibfk_3`) does not
	// match the `speed_class_id_fk` index name added above, which only names the index,
	// not the constraint - so it must be looked up dynamically before being dropped.
	"SET @speed_class_id_fk_name = (SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
	WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'members'
	AND COLUMN_NAME = 'speed_class_id' AND REFERENCED_TABLE_NAME = 'speed_classes' LIMIT 1);",

	"SET @speed_class_id_fk_drop_sql = CONCAT('ALTER TABLE members DROP FOREIGN KEY `', @speed_class_id_fk_name, '`');",

	"PREPARE speed_class_id_fk_drop_stmt FROM @speed_class_id_fk_drop_sql;",

	"EXECUTE speed_class_id_fk_drop_stmt;",

	"DEALLOCATE PREPARE speed_class_id_fk_drop_stmt;",

	"ALTER TABLE members
	DROP `speed_class_id`;",

	"INSERT INTO config
	SELECT 'default_regular_member_speed_class', sc.id
	FROM speed_classes sc
	WHERE sc.regular_member_default = 1;",

	"INSERT INTO config
	SELECT 'default_applicant_speed_class', sc.id
	FROM speed_classes sc
	WHERE sc.applicant_default = 1;",

	"ALTER TABLE `speed_classes`
	DROP `regular_member_default`,
	DROP `applicant_default`;"
),

	// ---- 1.2.0~alpha22 ----
	/**
	 * Add speed groups
	 *
	 * @author Michal Kliment
	 */
	array(
	"CREATE TABLE `speed_groups` (
		`id` INT(11) NOT NULL AUTO_INCREMENT ,
		`speed_group_id` INT(11) NULL DEFAULT NULL,
		`name` VARCHAR(255) NOT NULL,
		`d_ceil` BIGINT(11) NOT NULL ,
		`u_ceil` BIGINT(11) NOT NULL ,
		PRIMARY KEY (`id`),
		INDEX (`speed_group_id`)
	) ENGINE = InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

	"ALTER TABLE `speed_groups`
	ADD CONSTRAINT `parent_speed_group`
	FOREIGN KEY (`speed_group_id`)
	REFERENCES `speed_groups`(`id`)
	ON DELETE SET NULL ON UPDATE RESTRICT;",

	"INSERT INTO axo
	SELECT MAX(id)+1, 'Speed_groups_Controller', 'speed_groups', 'Speed groups' FROM axo;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
	VALUES ('38', 'Speed_groups_Controller', 'speed_groups');",

	"ALTER TABLE `subnets`
	ADD `speed_group_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD INDEX (`speed_group_id`),
	ADD CONSTRAINT `subnets_speed_group`
		FOREIGN KEY (`speed_group_id`)
		REFERENCES `speed_groups`(`id`)
		ON DELETE SET NULL ON UPDATE RESTRICT;",

	"ALTER TABLE `ip_addresses`
	ADD `speed_group_id` INT(11) NULL DEFAULT NULL AFTER `subnet_id`,
	ADD INDEX (`speed_group_id`),
	ADD CONSTRAINT `ip_addresses_speed_group`
		FOREIGN KEY (`speed_group_id`)
		REFERENCES `speed_groups`(`id`)
		ON DELETE SET NULL ON UPDATE RESTRICT;",

	"INSERT INTO speed_groups
	SELECT
		NULL,
		NULL,
		'" . __('Total') . "',
		REPLACE(
			REPLACE(
				REPLACE(
					REPLACE(
						download,
						'T', ''
					),
					'G', ''
				),
				'M', ''
			),
			'k', ''
		) * IF(
			download LIKE '%T', 1099511627776, 1
		) * IF(
			download LIKE '%G', 1073741824, 1
		) * IF(
			download LIKE '%M', 1048576, 1
		) * IF(
			download LIKE '%k', 1024, 1
		),
		REPLACE(
			REPLACE(
				REPLACE(
					REPLACE(
						upload,
						'T', ''
					),
					'G', ''
				),
				'M', ''
			),
			'k', ''
		) * IF(
			upload LIKE '%T', 1099511627776, 1
		) * IF(
			upload LIKE '%G', 1073741824, 1
		) * IF(
			upload LIKE '%M', 1048576, 1
		) * IF(
			upload LIKE '%k', 1024, 1
		)
	FROM
	(
		SELECT
			REPLACE(value, CONCAT(SUBSTRING_INDEX(value, '/', 1), '/'), '') AS download,
			SUBSTRING_INDEX(value, '/', 1) AS upload
		FROM config WHERE name LIKE 'qos_total_speed'
	) c;",

	"DELETE FROM config WHERE name LIKE 'qos_total_speed'",

	"UPDATE subnets s, speed_groups sg
	SET s.speed_group_id = sg.id
	WHERE s.qos = 1 AND sg.name LIKE '" . __('Total') . "'",

	"ALTER TABLE `subnets` DROP `qos`;"
),

	// ---- 1.2.0~alpha23 ----
	/**
	 * Add order number to members
	 * 
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `members`
		ADD `sequence_id` INT(11) NULL DEFAULT NULL AFTER `user_id`,
		ADD `sequence_number` VARCHAR(255) NULL DEFAULT NULL AFTER `sequence_id`,
		ADD INDEX (`sequence_id`),
		ADD UNIQUE (`sequence_number`),
		ADD CONSTRAINT `member_sequence`
			FOREIGN KEY (`sequence_id`)
			REFERENCES `sequences`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
),

	// ---- 1.2.0~alpha24 ----
	/**
	 * Added ticket system
	 * Improvement of Watcher model
	 * 
	 * @author Jakub Juračka
	 */
	array(
	// Create tables
	"CREATE TABLE `tickets` (
		`id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL COMMENT 'user id who added record',
		`member_id` int(11) DEFAULT NULL,
		`address_point_id` int(11) DEFAULT NULL,
		`type` int(11) NOT NULL,
		`name` varchar(100) COLLATE utf8_czech_ci NOT NULL,
		`email` varchar(100) COLLATE utf8_czech_ci NOT NULL,
		`phone` int(11) NOT NULL,
		`comment` text COLLATE utf8_czech_ci NOT NULL,
		`duration` float DEFAULT NULL,
		`state` int(11) NOT NULL,
		`priority` int(11) NOT NULL,
		`planned_date` datetime DEFAULT NULL,
		`done_date` datetime DEFAULT NULL,
		`upper_limit_date` date DEFAULT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_changes` (
		`id` int(11) NOT NULL,
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_changes_details` (
		`id` int(11) NOT NULL,
		`tickets_change_id` int(11) NOT NULL,
		`attribute` varchar(50) COLLATE utf8_czech_ci NOT NULL,
		`old_value` text COLLATE utf8_czech_ci NOT NULL,
		`new_value` text COLLATE utf8_czech_ci NOT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_comments` (
		`id` int(11) NOT NULL,
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL,
		`comment` text COLLATE utf8_czech_ci NOT NULL,
		`create_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"CREATE TABLE `tickets_users` (
		`ticket_id` int(11) NOT NULL,
		`user_id` int(11) NOT NULL
	  ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	// Keys
	
	"ALTER TABLE `tickets`
		ADD PRIMARY KEY (`id`),
		ADD KEY `user_id` (`user_id`),
		ADD KEY `address_point_id` (`address_point_id`),
		ADD KEY `tickets_ibfk_3` (`member_id`);",
	
	"ALTER TABLE `tickets_changes`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_changes_ibfk_1` (`ticket_id`),
		ADD KEY `tickets_changes_ibfk_2` (`user_id`);",
	
	"ALTER TABLE `tickets_changes_details`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_change_id` (`tickets_change_id`);",
	
	"ALTER TABLE `tickets_comments`
		ADD PRIMARY KEY (`id`),
		ADD KEY `tickets_comments_ibfk_1` (`ticket_id`),
		ADD KEY `user_id` (`user_id`);",
	
	"ALTER TABLE `tickets_users`
		ADD KEY `tickets_users_ibfk_1` (`ticket_id`),
		ADD KEY `tickets_users_ibfk_2` (`user_id`);",
	
	// Autoincrement
	
	"ALTER TABLE `tickets` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_changes` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_changes_details` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	"ALTER TABLE `tickets_comments` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT",
	
	// Foreign keys
	
	"ALTER TABLE `tickets`
		ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
		ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
		ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `tickets_changes`
		ADD CONSTRAINT `tickets_changes_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
		ADD CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;",
	
	"ALTER TABLE `tickets_changes_details`
		ADD CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes` (`id`);",
	
	"ALTER TABLE `tickets_comments`
		ADD CONSTRAINT `tickets_comments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
		ADD CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",
	
	"ALTER TABLE `tickets_users`
		ADD CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;",
	
	//////////////
	
	"INSERT INTO `config` (`name`, `value`) VALUES ('ticket_system_enabled', '0');",
    "INSERT INTO `axo` (SELECT MAX(id)+1, 'Ticket_system_Controller', 'ticket', 'Ticket system' FROM axo);",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Ticket_system_Controller', 'ticket');",
	"INSERT INTO `enum_type_names` (`id`, `type_name`) VALUES (17, 'Ticket types')",
	
	"ALTER TABLE `watchers` CHANGE `user_id` `aro_id` INT(11) NOT NULL;",
	"ALTER TABLE `watchers` ADD `aro_type` INT NOT NULL DEFAULT '1' AFTER `aro_id`;",
	"ALTER TABLE `watchers` DROP FOREIGN KEY `watchers_ibfk_1`;",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(NULL, 'New ticket added', '', '<p>Právě byl v systému Freenetis vytvořen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 21, 1, 0),
	(NULL, 'Ticket edited', '', '<p>Právě byl změnen tiket (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Nový stav tiketu:</span></p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa</strong>: {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p><strong><span><span style=\"color: #ff0000;\">Předchozí stav</span><span>,</span></span> <span style=\"color: #339966;\">Nový stav</span>, Nezměněno</strong></p>\n<p> </p>', NULL, 22, 1, 0),
	(NULL, 'Ticket added comment', '', '<p>Právě byl přidán komentář k tiketu (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Nový komentář:</strong></p>\n<p>{new_comment}</p>\n<p> </p>\n<hr />\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Detail tiketu: </span></p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p> </p>', NULL, 23, 1, 0),
	(NULL, 'Ticket technician notification', '', '<p>Právě Vám byl v systému Freenetis přiřazen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 24, 1, 0);",
	
	"CREATE TABLE `tickets_files` ( `ticket_id` INT(11) NOT NULL , `file_id` INT(11) NOT NULL ) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD INDEX `ticket_id` (`ticket_id`);",
	"ALTER TABLE `tickets_files` ADD INDEX `file_id` (`file_id`);",	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (NULL, 'ticket attachments', '6', NULL, CURRENT_TIMESTAMP, NULL, NULL);",
	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '6', '32', '1');",
	
),

	// ---- 1.2.0~alpha25 ----
	/**
	 * Allows administrator to add invalid address points
	 *
	 * @author David Raška <jeffraska@gmail.com>
	 */
	array(
	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Address_points_Controller', 'invalid_address_point', 'Invalid address points' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Address_points_Controller', 'invalid_address_point');"

),

	// ---- 1.2.0~alpha26 ----
	/**
	 * Update messages to use new format
	 *
	 * @author Michal Kliment <kliment@freenetis.org>
	 */
	array(
	"UPDATE messages
	SET
		email_text = REPLACE(REPLACE(email_text,'{', '{{ '), '}', ' }}'),
		sms_text = REPLACE(REPLACE(sms_text,'{', '{{ '), '}', ' }}')"

),

	// ---- 1.2.0~alpha27 ----
	/**
	 * Adds keys storage
	 * 
	 * @author Jakub Juracka, Michal Kliment
	 */
	array(
    "CREATE TABLE `keys` (
        `id` int(11) NOT NULL,
        `name` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL,
        `sequence_id` INT(11) NOT NULL,
        `address_point_id` int(11) DEFAULT NULL,
        `sequence_number` varchar(255) COLLATE utf8_czech_ci NOT NULL,
        `note` text COLLATE utf8_czech_ci,
        `user_id` int(11) DEFAULT NULL,
        `datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",

    "CREATE TABLE `key_borrowings` (
        `id` int(11) NOT NULL,
        `key_id` int(11) DEFAULT NULL,
        `user_id` int(11) NOT NULL COMMENT 'author',
        `note` text COLLATE utf8_czech_ci NOT NULL,
        `borrow_datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `return_datetime` datetime DEFAULT NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
    
    "ALTER TABLE `keys`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `name` (`name`),
    ADD KEY `sequence_number` (`sequence_number`),
    ADD KEY `sequence_id` (`sequence_id`),
    ADD KEY `address_point_id` (`address_point_id`),
    ADD KEY `user_id` (`user_id`);",

    "ALTER TABLE `key_borrowings`
    ADD PRIMARY KEY (`id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `key_id` (`key_id`);",

    "ALTER TABLE `keys` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
    "ALTER TABLE `key_borrowings` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",

    "ALTER TABLE `keys`
    ADD CONSTRAINT `keys_address_point` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
    ADD CONSTRAINT `keys_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",

    "ALTER TABLE `key_borrowings`
    ADD CONSTRAINT `key_borrowing_key` FOREIGN KEY (`key_id`) REFERENCES `keys` (`id`) ON DELETE CASCADE,
    ADD CONSTRAINT `key_borrowings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);",

    "INSERT INTO axo
    SELECT MAX(id)+1, 'Keys_Controller', 'keys', 'Keys' FROM axo;",

    "INSERT INTO axo
    SELECT MAX(id)+1, 'Settings_Controller', 'keys_settings', 'Keys' FROM axo;",

    "INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
    ('38', 'Keys_Controller', 'keys'),
    ('38', 'Settings_Controller', 'keys_settings');",
),

	// ---- 1.2.0~alpha28 ----
	/**
	 * Changes for implementing notifications service.
	 * Ticket system improvement
	 * Device autobackup
	 * Added network map
	 * Material repository
	 * Email queues update - added support for IMAP library
	 * 
	 * @author Jakub Juračka
	 */
	array(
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
        ADD CONSTRAINT `api_account_devices_ibfk_1` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT",
        
    "ALTER TABLE `tickets` CHANGE `phone` `phone` VARCHAR(20) NULL DEFAULT NULL, CHANGE `duration` `duration` VARCHAR(10) NULL DEFAULT NULL;",
    
    "ALTER TABLE `device_templates` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `default`;",
    "ALTER TABLE `devices` ADD `autobackup_type` SMALLINT NULL DEFAULT NULL AFTER `comment`;",
    "ALTER TABLE `devices` ADD `autobackup_state` SMALLINT NULL DEFAULT NULL AFTER `autobackup_type`;",
    
    "ALTER TABLE `tickets` CHANGE `planned_date` `planned_date_start` DATETIME NULL DEFAULT NULL;",
    "ALTER TABLE `tickets` ADD `planned_date_end` DATETIME NULL DEFAULT NULL AFTER `planned_date_start`;",
    "ALTER TABLE `tickets` ADD `agreed_date` DATETIME NULL DEFAULT NULL AFTER `planned_date_end`;",
    "UPDATE tickets SET planned_date_end = planned_date_start + INTERVAL 1 WEEK;",
    "ALTER TABLE `tickets` DROP `upper_limit_date`;",
    "UPDATE `tickets` SET `agreed_date` = `planned_date_start` WHERE `state` = 6;",
    "ALTER TABLE `tickets` CHANGE `planned_date_start` `planned_date_start` DATE NULL DEFAULT NULL, CHANGE `planned_date_end` `planned_date_end` DATE NULL DEFAULT NULL;",
    
    "ALTER TABLE `tickets` ADD `remote_identifier` VARCHAR(50) NULL DEFAULT NULL AFTER `id`;",
    // Update of ticket system foreign keys
    "ALTER TABLE `tickets` CHANGE `user_id` `user_id` INT(11) NULL COMMENT 'user id who added record';",
    "ALTER TABLE `tickets_changes` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_changes` DROP FOREIGN KEY `tickets_changes_ibfk_2`;",
    "ALTER TABLE `tickets_changes` ADD CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_changes_details` DROP FOREIGN KEY `tickets_changes_details_ibfk_1`;",
    "ALTER TABLE `tickets_changes_details` ADD CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_comments` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_comments` DROP FOREIGN KEY `tickets_comments_ibfk_2`;",
    "ALTER TABLE `tickets_comments` ADD CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` CHANGE `user_id` `user_id` INT(11) NULL;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_1`;", 
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;",
    "ALTER TABLE `tickets_users` DROP FOREIGN KEY `tickets_users_ibfk_2`;",
    "ALTER TABLE `tickets_users` ADD CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
    
    "ALTER TABLE `tickets` ADD `auto_close_date` DATE NULL DEFAULT NULL AFTER `done_date`;",
    
    "ALTER TABLE `tickets` ADD `title` VARCHAR(40) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL AFTER `type`;",
	
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(DEFAULT, 'Ticket - auto-close report', '', '<p><strong>Zpráva systému FreenetIS.</strong></p>\n<p>Právě došlo k automatickému uzavření <strong>{{total}} </strong>tiketů, které byly ve stavu Čeká se:<br />{{ticket_list}}</p>', NULL, 25, 0, 0);",
	
	"CREATE TABLE `tickets_reminders` (`id` INT NOT NULL AUTO_INCREMENT , `ticket_id` INT NOT NULL , `user_id` INT NOT NULL , `minutes` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" minutes before ticket \"agreed_date\"' , `hours` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" hours before ticket \"agreed_date\"' , `days` INT NULL DEFAULT NULL COMMENT 'Notify \"n\" days before ticket \"agreed_date\"' , `state` TINYINT NOT NULL , `self_created` TINYINT NULL DEFAULT '0', `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , `update_date` DATETIME on update CURRENT_TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_reminders` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT, ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (NULL, 'Tiket - připomenutí tiketu', '', '<p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p><hr /><br/> <p>Připomínka naplánovaného tiketu <strong>{{title}}</strong> v čase <strong>{{agreed_date}}</strong>. </p><br/><p><u>Detail tiketu:</u></p>\n<p><strong>Jméno:</strong> {{name}}</p>\n<p><strong>Adresa:</strong> {{address}}</p>\n<p><strong>Kontaktní informace:</strong> {{contact}}</p>\n<p><strong>Typ: </strong>{{type}}</p>\n<p><strong>Komentář: </strong>{{comment}}</p>\n<p><strong>Priorita:</strong> {{priority}}</p>\n<p><strong>Stav:</strong> <strong style=\"color:red;\">{{state}}</strong></p>\n<p><strong>Plánováno od:</strong> {{planned_date_start}}</p>\n<p><strong>Plánováno do: </strong>{{planned_date_end}}</p>\n<p><strong>Domluveno na: </strong><strong style=\"color:red;\">{{agreed_date}}</strong></p>\n<p><strong>Doba trvání práce:</strong> {{duration}}</p>\n<p><strong>Odkaz: </strong>{{link}}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {{techs}}</p><p></p><br/><hr />\n     <p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p>', NULL, 26, 0, 0)",
    
    "INSERT INTO `axo` (`id`, `section_value`, `value`, `name`) SELECT MAX(`id`)+1, 'Network_map_Controller', 'network_map', 'Network map' FROM `axo`;",
    
    "ALTER TABLE `jobs` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `job_report_id`;",
	"ALTER TABLE `jobs` CHANGE `suggest_amount` `suggest_amount` INT(11) NULL DEFAULT NULL COMMENT 'suggest amount by user', CHANGE `km` `km` INT(11) NULL DEFAULT NULL, CHANGE `state` `state` TINYINT(1) NULL DEFAULT NULL;",
	"ALTER TABLE `jobs` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"CREATE TABLE `materials` ( `id` INT NOT NULL AUTO_INCREMENT , `name` VARCHAR(255) NOT NULL , `default_units` VARCHAR(10) NOT NULL , `ean` VARCHAR(70) NULL DEFAULT NULL , `serial_number` VARCHAR(255) NULL DEFAULT NULL , `default_unit_price` FLOAT NULL DEFAULT NULL , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `materials` ADD `is_default` TINYINT NULL DEFAULT NULL AFTER `default_unit_price`;",
	"CREATE TABLE `job_report_materials` ( `id` INT NOT NULL AUTO_INCREMENT , `comment` TEXT NULL DEFAULT NULL , `quantity` FLOAT NULL DEFAULT NULL , `units` VARCHAR(10) NULL DEFAULT NULL , `ean` VARCHAR(70) NULL DEFAULT NULL , `serial_number` VARCHAR(255) NULL DEFAULT NULL , `create_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , PRIMARY KEY (`id`)) ENGINE = InnoDB;",
	"ALTER TABLE `job_report_materials` ADD `material_id` INT NOT NULL AFTER `id`;",
	"ALTER TABLE `job_report_materials` ADD `job_report_id` INT NOT NULL AFTER `material_id`;",
	"ALTER TABLE `job_report_materials` ADD `added_by_id` INT NULL DEFAULT NULL AFTER `job_report_id`;",
	"ALTER TABLE `job_report_materials` ADD `last_edit_by_id` INT NULL DEFAULT NULL AFTER `added_by_id`;",
	"ALTER TABLE `job_report_materials` ADD `unit_price` FLOAT NULL DEFAULT NULL AFTER `serial_number`;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`job_report_id`) REFERENCES `job_reports`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`material_id`) REFERENCES `materials`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`added_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"ALTER TABLE `job_report_materials` ADD FOREIGN KEY (`last_edit_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;",
	"ALTER TABLE `job_reports` ADD `ticket_id` INT NULL DEFAULT NULL AFTER `user_id`;",
	"ALTER TABLE `job_reports` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;",
	"ALTER TABLE `job_reports` CHANGE `approval_template_id` `approval_template_id` INT(11) NULL DEFAULT NULL;",
	"INSERT INTO `axo` SELECT MAX(id)+1, 'Work_reports_Controller', 'material', 'Material' FROM axo;",
	
	"ALTER TABLE `job_reports` ADD `state` TINYINT NULL DEFAULT NULL AFTER `type`;",
	"UPDATE job_reports SET state = 1 WHERE ticket_id IS NOT NULL",
	
	"ALTER TABLE `materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	"ALTER TABLE `job_report_materials` ADD `part_number` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`;",
	
	"ALTER TABLE `email_queues` ADD INDEX(`access_time`);",
	"ALTER TABLE `email_queues` ADD `message_id` TEXT NULL DEFAULT NULL AFTER `id`;",
	"ALTER TABLE `email_queues` ADD `create_date` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `access_time`;",
	"ALTER TABLE `email_queues` ADD `from_name` VARCHAR(255) NULL DEFAULT NULL AFTER `from`;",
	"ALTER TABLE `email_queues` ADD `to_name` VARCHAR(255) NULL DEFAULT NULL AFTER `to`;",
	"ALTER TABLE `email_queues` ADD `prev_email_queue_id` INT NULL DEFAULT NULL COMMENT 'Internal link between messages' AFTER `message_id`;",
	"ALTER TABLE `email_queues` ADD FOREIGN KEY (`prev_email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	"ALTER TABLE `email_queues` ADD `body_plain_text` TEXT NULL DEFAULT NULL AFTER `body`;",
	"ALTER TABLE `tickets` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `address_point_id`;",
	"ALTER TABLE `tickets` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
	'ALTER TABLE `files` CHANGE `creator_id` `creator_id` INT(11) NULL DEFAULT NULL;',
	"ALTER TABLE `files` ADD `email_queue_id` INT NULL DEFAULT NULL AFTER `file_category_id`;",
	"ALTER TABLE `files` ADD FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues`(`id`) ON DELETE SET NULL ON UPDATE SET NULL;",
),

	// ---- 1.2.0~alpha29 ----
	/**
	 * Add support for databa
	 * 
	 * @author Michal Kliment
	 */
	array(
    "CREATE TABLE sessions
	(
		session_id VARCHAR(40) NOT NULL,
		last_activity INT(11) NOT NULL,
		data TEXT NOT NULL,
		PRIMARY KEY (session_id)
	);",
),

	// ---- 1.2.0~alpha30 ----
	/**
	 * Login logs support IPv6 addresses (up to 45 characters), strict SQL mode
	 * rejects longer values than column size.
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `login_logs` MODIFY `IP_address` VARCHAR(45) COLLATE utf8_czech_ci NOT NULL;",
),

	// ---- 1.2.0~alpha31 ----
	/**
	 * Monitoring notifications are rendered with list of all hosts (variable
	 * hosts), messages with old single-host format are converted (#1284).
	 *
	 * @author Michal Kliment
	 */
	array(
	"UPDATE messages
	SET email_text = CONCAT(
		'{% for host in hosts %}',
		REPLACE(REPLACE(REPLACE(REPLACE(email_text,
			'{{ device_name }}', '{{ host.device_name }}'),
			'{{device_name}}', '{{ host.device_name }}'),
			'{{ state_changed_date }}', '{{ host.state_changed_date }}'),
			'{{state_changed_date}}', '{{ host.state_changed_date }}'),
		'{% endfor %}'
	)
	WHERE type IN (14, 15) AND email_text IS NOT NULL
		AND email_text NOT LIKE '%hosts%'",

	// name is used as subject of e-mail
	"UPDATE messages SET name = 'Host is unreachable'
	WHERE type = 14 AND name LIKE '%device_name%'",

	"UPDATE messages SET name = 'Host is again reachable'
	WHERE type = 15 AND name LIKE '%device_name%'",
),

	// ---- 1.2.0~alpha32 ----
	/**
	 * Body of e-mail may be longer than 64 kB, e.g. report of automatic activation
	 * of notification messages lists all affected members.
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `email_queues` MODIFY `body` MEDIUMTEXT COLLATE utf8_czech_ci NOT NULL",
),

	// ---- 1.2.0~alpha33 ----
	/**
	 * Foreign key of comments thread of request referenced table comments instead
	 * of comments_threads, so the first comment of request could not be added.
	 *
	 * @author Michal Kliment
	 */
	array(
	"ALTER TABLE `requests` DROP FOREIGN KEY `requests_ibfk_3`",

	"UPDATE `requests` SET `comments_thread_id` = NULL
	WHERE `comments_thread_id` IS NOT NULL AND `comments_thread_id` NOT IN
	(
		SELECT `id` FROM `comments_threads`
	)",

	"ALTER TABLE `requests` ADD CONSTRAINT `requests_ibfk_3`
	FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`)
	ON DELETE SET NULL",
),

	// ---- 1.2.0~alpha35 ----
	/**
	 * The old Android mobile app was removed (#1314): its device tokens for
	 * Firebase push notifications and its settings are dropped.
	 *
	 * @author Michal Kliment
	 */
	array(
	"DROP TABLE IF EXISTS `api_account_devices`",

	"DELETE FROM `config` WHERE `name` IN
	(
		'mobile_app',
		'notification_phone_enabled',
		'notification_server_url',
		'notification_server_token',
		'last_mobile_app_version_notified'
	)",
)
);

// ---- 1.2.0~alpha34 ----

/**
 * Comments and comments of redirections were stored without escaping and
 * printed raw (XSS, #1232). New ones are escaped on save, this escapes the
 * already stored ones. Existing HTML entities are kept, so comments which are
 * already escaped stay unchanged.
 *
 * @author Michal Kliment
 * @return boolean
 */
function upgrade_1_2_0_after()
{
	$db = Database::instance();

	$escape = function ($text)
	{
		return htmlspecialchars(
				$text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8', FALSE
		);
	};

	$comments = $db->query("
		SELECT id, text FROM comments
		WHERE text LIKE '%<%' OR text LIKE '%>%' OR text LIKE '%\"%'
			OR text LIKE '%''%' OR text LIKE '%&%'
	");

	foreach ($comments as $comment)
	{
		$text = $escape($comment->text);

		if ($text !== $comment->text)
		{
			$db->update('comments', array('text' => $text), array
			(
				'id' => $comment->id
			));
		}
	}

	$redirections = $db->query("
		SELECT message_id, ip_address_id, comment FROM messages_ip_addresses
		WHERE comment LIKE '%<%' OR comment LIKE '%>%' OR comment LIKE '%\"%'
			OR comment LIKE '%''%' OR comment LIKE '%&%'
	");

	foreach ($redirections as $redirection)
	{
		$comment = $escape($redirection->comment);

		if ($comment !== $redirection->comment)
		{
			$db->update('messages_ip_addresses', array('comment' => $comment), array
			(
				'message_id'	=> $redirection->message_id,
				'ip_address_id'	=> $redirection->ip_address_id
			));
		}
	}

	return TRUE;
}
