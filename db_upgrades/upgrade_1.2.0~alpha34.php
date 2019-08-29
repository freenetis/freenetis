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
 *
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha34'] = array
(
	"ALTER TABLE invoices ADD date_pay date AFTER date_vat",

	"ALTER TABLE invoices ADD debt double AFTER status",

	"ALTER TABLE towns ADD post_office VARCHAR(255) AFTER zip_code",

	"ALTER TABLE address_points ADD cto_connection_type INT(11) NOT NULL DEFAULT '4' AFTER adm_code",

	"ALTER TABLE address_points ADD dwelling_count INT(11) NOT NULL DEFAULT '1' AFTER cto_connection_type",

	"ALTER TABLE `towns` ADD `town_code` INT(11) NULL DEFAULT NULL AFTER `id`, ADD INDEX (`town_code`)",

	"UPDATE towns SET post_office = town",

	"UPDATE towns SET quarter = town WHERE quarter IS NULL OR quarter = ''",

	"CREATE TABLE `invoices_messages` (
	  `id` int(11) NOT NULL,
	  `invoice_id` int(11) NOT NULL,
	  `user_id` int(11) NOT NULL,
	  `file_id` int(11) DEFAULT NULL,
	  `type` int(11) NOT NULL,
	  `email_text` text NOT NULL,
	  `emails` varchar(255) NOT NULL,
	  `sms_text` text NOT NULL,
	  `phones` varchar(255) NOT NULL,
	  `date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
	) ENGINE=InnoDB DEFAULT CHARSET=utf8;",

	"ALTER TABLE `invoices_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `file_id` (`file_id`),
  ADD KEY `type` (`type`);",

	"ALTER TABLE `invoices_messages`
  	MODIFY `id` int(11) NOT NULL AUTO_INCREMENT",

	"ALTER TABLE `sms_messages` ADD `delivered_date` DATETIME NULL DEFAULT NULL AFTER `send_date`;",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(NULL, 'First notification of not paid invoice', NULL, NULL, NULL, '25', NULL, '0'),
	(NULL, 'Second notification of not paid invoice', NULL, NULL, NULL, '26', NULL, '0'),
	(NULL, 'Third notification of not paid invoice', NULL, NULL, NULL, '27', NULL, '0'),
	(NULL, 'Fourth notification of not paid invoice', NULL, NULL, NULL, '28', NULL, '0'),
	(NULL, 'Last notification of not paid invoice', NULL, NULL, NULL, '29', NULL, '0');"
); // end of $upgrade_sql['1.2.0~alpha34']
