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


$upgrade_sql['1.2.0~alpha15'] = array
(
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	  (NULL, 'Invoice notification message', 'We are sending you invoice.', NULL, NULL, 20, NULL, 1);",
	
	"UPDATE messages m, config c
	SET m.email_text = c.value
	WHERE c.name LIKE 'invoice_email_text' AND m.type = 20",
	
	"DELETE FROM `config` WHERE `name` = 'invoice_email_text'",
	
	"INSERT INTO axo
	SELECT MAX(id)+1, 'Sms_messages_Controller', 'sms_message', 'SMS message' FROM axo",
	
	"INSERT INTO `axo_map` (`acl_id` ,`section_value` ,`value`)
	VALUES ('38', 'Sms_messages_Controller', 'sms_message');",
	
	"UPDATE sms_messages SET state = 5 WHERE type = 1 AND state = 2;",
	
	"UPDATE sms_messages SET state = 4 WHERE type = 1 AND state = 1;",
	
	"UPDATE sms_messages SET state = 3 WHERE type = 1 AND state = 0;",
	
	"UPDATE sms_messages SET state = 2 WHERE type = 0 AND state = 1;",
	
	"UPDATE sms_messages SET state = 1 WHERE type = 0 AND state = 0;",
	
	"UPDATE sms_messages SET type = 2 WHERE type = 1;",
	
	"UPDATE sms_messages SET type = 1 WHERE type = 0;",
	
	"ALTER TABLE `contracts` ADD `type` TINYINT NOT NULL AFTER `member_id` ;",
	
	"UPDATE contracts SET type = 1",
	
	"ALTER TABLE `contracts` ADD INDEX (`type`) ;",
	
	"ALTER TABLE `contracts`
		ADD `contract_id` INT(11) NULL DEFAULT NULL AFTER `member_id`;",
	
	"ALTER TABLE `contracts` ADD INDEX (`contract_id`)",
	
	"ALTER TABLE `contracts`
		ADD FOREIGN KEY (`contract_id`)
		REFERENCES `contracts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"RENAME TABLE `contracts_files` TO `contracts_scans`",
	
	"ALTER TABLE `members_fees`
		ADD `contract_id` INT(11) NULL DEFAULT NULL AFTER `member_id`",
	
	"ALTER TABLE `members_fees` ADD INDEX (`contract_id`);",
	
	"ALTER TABLE `members_fees`
		ADD FOREIGN KEY (`contract_id`)
		REFERENCES `contracts` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"UPDATE `enum_types`
		SET `value` = 'internet'
		WHERE value LIKE 'service' AND type_id = 6",
	
	"UPDATE config
		SET name = 'default_member_order_number_sequence'
		WHERE name LIKE 'member_order_number_sequence'",
	
	"ALTER TABLE members
		ADD sequence_id INT(11) NULL DEFAULT NULL AFTER `id`;",
	
	"ALTER TABLE `members` ADD INDEX (`sequence_id`);",
	
	"ALTER TABLE `members`
		ADD FOREIGN KEY (`sequence_id`)
		REFERENCES `sequences` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;",
	
	"UPDATE members m, sequences s
		SET m.sequence_id = s.id
		WHERE s.type = 3 AND
		(LENGTH(s.prefix) + s.num_length) = LENGTH(m.order_number) AND
		SUBSTRING(m.order_number, 1, LENGTH(s.prefix)) LIKE s.prefix",
	
	"RENAME TABLE variable_symbols TO symbols",
	
	"ALTER TABLE `symbols`
		CHANGE `variable_symbol` `symbol` VARCHAR(10) CHARACTER SET utf8 COLLATE utf8_czech_ci NOT NULL;",
	
	"ALTER TABLE `symbols` ADD `type` INT(11) NOT NULL AFTER `account_id`",
	
	"ALTER TABLE `symbols` ADD INDEX (`type`);",
	
	"UPDATE symbols SET type = 1",
	
	"UPDATE axo
		SET section_value = 'Symbols_Controller', value = 'symbol', name = 'Symbol'
		WHERE section_value LIKE 'Variable_Symbols_Controller' AND value LIKE 'variable_symbols'",
	
	"UPDATE axo_map
		SET section_value = 'Symbols_Controller', value = 'symbol'
		WHERE section_value LIKE 'Variable_Symbols_Controller' AND value LIKE 'variable_symbols'",
	
	"ALTER TABLE `symbols` ADD `member_id` INT(11) NOT NULL AFTER `account_id`;",
	
	"ALTER TABLE `symbols` ADD INDEX (`member_id`);",
	
	"UPDATE symbols s, accounts a
		SET s.member_id = a.member_id
		WHERE s.account_id = a.id",
	
	"ALTER TABLE `symbols`
		ADD FOREIGN KEY (`member_id`)
		REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"ALTER TABLE `symbols` DROP FOREIGN KEY `symbols_ibfk_1`;",
	
	"ALTER TABLE `symbols` DROP `account_id`;",
	
	"UPDATE config
		SET name = 'variable_symbols_generator_id'
		WHERE name LIKE 'variable_key_generator_id'",
	
	"UPDATE `config`
		SET name = 'notification_contract_expiration_group'
		WHERE name = 'notification_fee_expiration_group'",
	
	"UPDATE `config`
		SET name = 'notification_contract_expiration'
		WHERE name = 'notification_fee_expiration'",
	
); // end of $upgrade_sql['1.2.0~alpha15']