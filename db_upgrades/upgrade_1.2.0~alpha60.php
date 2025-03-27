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
 * Database upgrade adds some new features to sequences (linking to other sequences and bank accounts),
 * adds optional invoice sequence ID and bank account to members,
 * creates table for linking sequences with external IDs and adds new field note to fees table.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha60'] = array
(
	"ALTER TABLE `sequences`
	ADD `sequence_id` INT(11) NULL DEFAULT NULL AFTER `id`,
	ADD `bank_account_id` INT(11) NULL DEFAULT NULL AFTER `sequence_id`,
	ADD INDEX (`sequence_id`),
	ADD INDEX (`bank_account_id`),
	ADD CONSTRAINT `sequences_sequence` FOREIGN KEY (`sequence_id`) REFERENCES `sequences`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
	ADD CONSTRAINT `sequences_bank_account` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"ALTER TABLE `members`
	ADD `invoice_sequence_id` INT(11) NULL DEFAULT NULL AFTER `sequence_id`,
	ADD `bank_account_id` INT(11) NULL DEFAULT NULL AFTER `invoice_sequence_id`,
	ADD INDEX (`invoice_sequence_id`),
	ADD INDEX (`bank_account_id`),
	ADD CONSTRAINT `members_invoice_sequence` FOREIGN KEY (`invoice_sequence_id`) REFERENCES `sequences`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
	ADD CONSTRAINT `members_bank_account` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts`(`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"CREATE TABLE `external_ids_sequences` (
		`external_id_id` INT(11) NOT NULL,
		`sequence_id` INT(11) NOT NULL,
		INDEX (`external_id_id`),
		INDEX (`sequence_id`)
	) ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_czech_ci;",
	
	"ALTER TABLE `external_ids_sequences`
	ADD CONSTRAINT `external_ids_sequences_external_id` FOREIGN KEY (`external_id_id`) REFERENCES `external_ids`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
	ADD CONSTRAINT `external_ids_sequences_sequence` FOREIGN KEY (`sequence_id`) REFERENCES `sequences`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"ALTER TABLE `fees`
	ADD `note` TEXT NOT NULL DEFAULT '' AFTER `cto_connection_type_id`;",
); // end of $upgrade_sql['1.2.0~alpha60']
