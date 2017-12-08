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
 * Changes for SMS messages
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha33'] = array
(
	"ALTER TABLE `sms_messages`
		ADD `sender_id` INT(11) NULL DEFAULT NULL AFTER `id`,
		ADD `receiver_id` INT(11) NULL DEFAULT NULL AFTER `sender_id`,
		ADD `driver_message_id` INT(11) NULL DEFAULT NULL AFTER `driver`,
		ADD `parts` INT(11) NULL DEFAULT NULL AFTER `message`,
		ADD `billed` DOUBLE NULL DEFAULT NULL AFTER `parts`,
		ADD INDEX(`sender_id`),
		ADD INDEX(`receiver_id`),
		ADD INDEX(`driver`),
		ADD INDEX(`driver_message_id`),
		ADD INDEX(`type`),
		ADD INDEX(`state`),
		ADD INDEX(`parts`),
		ADD INDEX(`billed`);",

	"ALTER TABLE `sms_messages`
		CHANGE `sender` `sender_number` VARCHAR(14)
			CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL,
		CHANGE `receiver` `receiver_number` VARCHAR(14)
			CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL,
		CHANGE `text` `text` TEXT
			CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL,
		CHANGE `message` `error_message` VARCHAR(255)
			CHARACTER SET utf8 COLLATE utf8_czech_ci NULL DEFAULT NULL;",

	"UPDATE sms_messages s,
	(
	    SELECT
			CONCAT(ct.country_code, c.value) AS sender,
			uc.user_id AS sender_id
	    FROM contacts c
	    JOIN contacts_countries cc ON cc.contact_id = c.id AND c.type = 21
	    JOIN countries ct ON cc.country_id = ct.id
	    JOIN users_contacts uc ON uc.contact_id = c.id
	) c
	SET s.sender_id = c.sender_id
	WHERE c.sender = s.sender_number",

	"UPDATE sms_messages s,
	(
	    SELECT
			CONCAT(ct.country_code, c.value) AS receiver,
			uc.user_id AS receiver_id
	    FROM contacts c
	    JOIN contacts_countries cc ON cc.contact_id = c.id AND c.type = 21
	    JOIN countries ct ON cc.country_id = ct.id
	    JOIN users_contacts uc ON uc.contact_id = c.id
	) c
	SET s.receiver_id = c.receiver_id
	WHERE c.receiver = s.receiver_number",

	"ALTER TABLE `sms_messages`
		ADD CONSTRAINT `sender_id`
			FOREIGN KEY (`sender_id`)
			REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
		ADD CONSTRAINT `receiver_id`
			FOREIGN KEY (`receiver_id`)
			REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",

	"UPDATE sms_messages
	SET
		parts = SUBSTRING_INDEX(
			SUBSTRING_INDEX(SUBSTRING_INDEX(error_message, ',', -2), ',', 1), ':', -1
		),
		billed = REPLACE(
			SUBSTRING_INDEX(
				SUBSTRING_INDEX(
					SUBSTRING_INDEX(error_message, ',', -2), ',', -1
				), ':', -1
			), 'Kč', ''
		),
		error_message = ''
	WHERE state = 3",

	"INSERT INTO config
	SELECT 'sms_phone_number2', (
		SELECT value FROM config WHERE name LIKE 'sms_sender_number'
	)",

	"INSERT INTO config
	SELECT 'sms_phone_number3', (
		SELECT value FROM config WHERE name LIKE 'sms_sender_number'
	)",

	"INSERT INTO config
	SELECT 'sms_phone_number4', (
		SELECT value FROM config WHERE name LIKE 'sms_sender_number'
	)",

	"DELETE FROM config WHERE name LIKE 'sms_sender_number'",

); // end of $upgrade_sql['1.2.0~alpha33']
