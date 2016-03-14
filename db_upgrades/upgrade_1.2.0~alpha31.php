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
 * Sets up speed class in internet's tariff to default speed class
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha31'] = array
(
	"UPDATE speed_classes sc, config c, members_fees mf, fees f
	SET mf.speed_class_id = sc.id
	WHERE sc.regular_member_default = 1 AND c.name LIKE 'fee_type_internet' AND mf.fee_id = f.id AND f.type_id = c.value",
	
	"ALTER TABLE `invoice_items`
	CHANGE `quantity` `quantity` DOUBLE NOT NULL DEFAULT '1',
	CHANGE `author_fee` `author_fee` DOUBLE NOT NULL DEFAULT '0',
	CHANGE `contractual_increase` `contractual_increase` DOUBLE NOT NULL DEFAULT '0';",
	
	"INSERT INTO contacts
	SELECT NULL, 21, REPLACE(piu.phone_number, ct.country_code, '')
	FROM phone_invoice_users piu
	JOIN countries ct ON ct.country_code NOT LIKE '' AND piu.phone_number LIKE CONCAT(ct.country_code, '%')
	LEFT JOIN contacts c ON piu.phone_number LIKE CONCAT(ct.country_code, c.value)
	WHERE piu.phone_number NOT LIKE '' AND c.id IS NULL",
	
	"INSERT INTO contacts_countries
	SELECT c.id, ct.id
	FROM contacts c
	LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
	LEFT JOIN phone_invoice_users piu ON piu.contact_id IS NULL AND piu.phone_number LIKE CONCAT('%', c.value)
	LEFT JOIN countries ct ON ct.country_code NOT LIKE '' AND piu.phone_number LIKE CONCAT(ct.country_code, '%')
	WHERE c.type = 21 AND cc.country_id IS NULL",
	
	"UPDATE phone_invoice_users piu, countries ct, contacts c
	SET piu.contact_id = c.id
	WHERE piu.contact_id IS NULL AND piu.phone_number NOT LIKE ''
	AND ct.country_code NOT LIKE ''
	AND piu.phone_number LIKE CONCAT(ct.country_code, c.value)",
	
	"ALTER TABLE `phone_invoice_users` DROP `phone_number`;",
	
	"ALTER TABLE `phone_invoice_users`
	ADD `phone_group_id` INT(11) NULL DEFAULT NULL AFTER `phone_invoice_id`;",
	
	"ALTER TABLE `phone_invoice_users` ADD INDEX(`phone_group_id`);",
	
	"UPDATE phone_invoice_users piu, phone_groups_contacts pgc
	SET piu.phone_group_id = pgc.phone_group_id
	WHERE piu.contact_id = pgc.contact_id",
	
	"ALTER TABLE `phone_invoice_users`
	ADD CONSTRAINT `phone_group` FOREIGN KEY (`phone_group_id`)
	REFERENCES `phone_groups`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `phone_invoice_users`
	DROP `services_price`,
	DROP `services_tax`,
	DROP `services_no_tax_price`,
	DROP `fees_price`,
	DROP `fees_tax`;",
	
	"ALTER TABLE `phone_roaming_sms_messages`
	ADD `description` VARCHAR(200) NULL DEFAULT NULL AFTER `number`;",

	"UPDATE `phone_roaming_sms_messages`
	SET description = SUBSTRING_INDEX(roaming_zone, '-', 1)",

	"UPDATE `phone_roaming_sms_messages`
	SET roaming_zone = IF(SUBSTRING_INDEX(roaming_zone, '-', -1) <> description, SUBSTRING_INDEX(roaming_zone, '-', -1), '')",
	
	"ALTER TABLE `phone_fixed_calls`
	CHANGE `destiny` `description` VARCHAR(200)
	CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",
	
	"ALTER TABLE `phone_connections`
	ADD `description` VARCHAR(200) NULL DEFAULT NULL AFTER `apn`;",
	
	"ALTER TABLE `phone_vpn_calls` DROP `group`;",
	
	"CREATE TABLE `phone_invoice_user_items` (
	  `id` int(11) NOT NULL,
	  `phone_invoice_user_id` int(11) NOT NULL,
	  `vat_rate_id` int(11) NOT NULL,
	  `type` int(11) NOT NULL,
	  `datetime` datetime NOT NULL,
	  `description` varchar(255) COLLATE utf8_czech_ci NOT NULL,
	  `price` float NOT NULL,
	  `private` tinyint(1) NOT NULL DEFAULT '1',
	  `length` time DEFAULT NULL,
	  `transfered` int(11) DEFAULT NULL,
	  `number` varchar(15) COLLATE utf8_czech_ci DEFAULT NULL,
	  `period` varchar(100) COLLATE utf8_czech_ci DEFAULT NULL,
	  `apn` varchar(100) COLLATE utf8_czech_ci DEFAULT NULL,
	  `roaming_zone` varchar(200) COLLATE utf8_czech_ci DEFAULT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `phone_invoice_user_items`
	ADD PRIMARY KEY (`id`),
	ADD KEY `phone_invoice_user_id` (`phone_invoice_user_id`),
	ADD KEY `vat_rate_id` (`vat_rate_id`),
	ADD KEY `private` (`private`),
	ADD KEY `type` (`type`);",
	
	"ALTER TABLE `phone_invoice_user_items`
	MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;",
	
	"ALTER TABLE `phone_invoice_user_items`
	ADD CONSTRAINT `phone_invoice_user` FOREIGN KEY (`phone_invoice_user_id`)
	REFERENCES `phone_invoice_users`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"ALTER TABLE `phone_invoice_user_items`
	ADD  CONSTRAINT `vat_rate` FOREIGN KEY (`vat_rate_id`)
	REFERENCES `vat_rates`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 1, datetime, description, price, private, length, NULL, number, period, NULL, NULL
	FROM phone_calls p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 2, datetime, description, price, private, length, NULL, number, period, NULL, NULL
	FROM phone_fixed_calls p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 3, datetime, '', price, private, length, NULL, number, period, NULL, NULL
	FROM phone_vpn_calls p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 4, datetime, description, price, private, NULL, NULL, number, period, NULL, NULL
	FROM phone_sms_messages p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 6, datetime, description, price, private, NULL, transfered, NULL, period, apn, NULL
	FROM phone_connections p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 7, datetime, description, price, private, NULL, NULL, number, NULL, NULL, NULL
	FROM phone_pays p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, pi.vat_rate_id, 11, datetime, description, price, private, NULL, NULL, number, NULL, NULL, roaming_zone
	FROM phone_roaming_sms_messages p
	JOIN phone_invoice_users piu ON p.phone_invoice_user_id = piu.id
	JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id",
	
	"INSERT INTO phone_invoice_user_items
	SELECT NULL, phone_invoice_user_id, vr.id, 8, datetime, description, price, private, NULL, NULL, number, NULL, NULL, NULL
	FROM phone_thirdparty_pays p, vat_rates vr
	WHERE vr.type = 1 AND CURDATE() BETWEEN vr.valid_from AND vr.valid_to",
	
	"UPDATE phone_invoice_user_items piui, phone_invoice_users piu, phone_groups_contacts pgc, phone_groups pg
	SET piui.private = IF(pg.type = 1, 0, 1)
	WHERE piui.phone_invoice_user_id = piu.id AND pgc.contact_id = piu.contact_id AND pgc.phone_group_id = pg.id",
	
	"DROP TABLE phone_connections",
	
	"DROP TABLE phone_fixed_calls",

	"DROP TABLE phone_vpn_calls",
	
	"DROP TABLE phone_calls",
	
	"DROP TABLE phone_pays",
	
	"DROP TABLE phone_sms_messages",
	
	"DROP TABLE phone_roaming_sms_messages",
	
	"DROP TABLE phone_thirdparty_pays",
	
	"ALTER TABLE phone_invoices
	DROP FOREIGN KEY phone_invoices_ibfk_1,
	DROP `total_price`,
	DROP `tax`,
	DROP `vat_rate_id`;",
	
	"UPDATE axo
	SET value = 'phones_invoices', name = 'Phone invoices'
	WHERE section_value = 'Phone_invoices_Controller' AND value = 'invoices'",
	
	"UPDATE `axo_map`
	SET value = 'phone_invoices'
	WHERE
		`section_value` LIKE 'Phone_invoices_Controller' AND
		`value` LIKE 'invoices'",
	
	"INSERT INTO axo
	SELECT
		MAX(id)+1,
		'Phone_invoices_Controller',
		'phone_notes',
		'Phone credit and debit notes'
	FROM axo",
	
	"INSERT INTO axo
	SELECT
		MAX(id)+1,
		'Phone_invoices_Controller',
		'phone_groups',
		'Phone groups from phone invoices'
	FROM axo",
	
	"INSERT INTO axo
	SELECT
		MAX(id)+1,
		'Phone_invoice_users_Controller',
		'phone_invoice_users',
		'Users from phone invoice'
	FROM axo",
	
	"INSERT INTO axo
	SELECT
		MAX(id)+1,
		'Phone_invoice_user_items_Controller',
		'phone_invoice_user_items',
		'Items of users from phone invoice'
	FROM axo",
	
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`)
	VALUES
		('38', 'Phone_invoices_Controller', 'phone_notes'),
		('38', 'Phone_invoices_Controller', 'phone_groups'),
		('38', 'Phone_invoice_users_Controller', 'phone_invoice_users'),
		('38', 'Phone_invoice_user_items_Controller', 'phone_invoice_user_items');",
	
); // end of $upgrade_sql['1.2.0~alpha31']