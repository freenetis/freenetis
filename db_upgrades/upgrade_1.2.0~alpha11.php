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
 * - Address point contacts.
 * - Email queue access_time index added.
 * - Delete of voip and voip sips and all uses of these functions.
 *
 * @author Ondřej Fibich <ondrej.fibich@gmail.com>
 */
$upgrade_sql['1.2.0~alpha11'] = array
(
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

	/* Optimization of email queues */
	"ALTER TABLE `email_queues` ADD INDEX(`access_time`);",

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
);
