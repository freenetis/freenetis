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
 * Alters foreign keys in order to allow member delete. Names of foreign keys is
 * not fixed (auto-creation) thus for some deployments this can cause some
 * failures.
 *
 * @author Ondřej Fibich <ondrej.fibich@gmail.com>
 */
$upgrade_sql['1.2.0~alpha11'] = array
(
	"CREATE TABLE `address_points_contacts` (
	`address_point_id` int(10) NOT NULL,
	`contact_id` int(10) NOT NULL,
	`comment` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `address_points_contacts` ADD INDEX `contact_id` (`contact_id`);",
	
	"ALTER TABLE `address_points_contacts` ADD PRIMARY KEY (`address_point_id`, `contact_id`) USING BTREE",

	"ALTER TABLE `address_points_contacts`
		ADD CONSTRAINT `address_points_contacts_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `address_points_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE;",
	
	"ALTER TABLE `users_contacts` ADD `comment` VARCHAR(255) NULL DEFAULT NULL AFTER `mail_redirection`;",
		
	"INSERT INTO axo (id, section_value, value, name) SELECT MAX(id)+1, 'Address_points_Controller', 'contact', 'Contact of address point' FROM axo",
	
	"INSERT INTO axo_map (acl_id, section_value, value) VALUES (38, 'Address_points_Controller', 'contact')",
	
	"ALTER TABLE `email_queues` ADD INDEX(`access_time`);"
);
