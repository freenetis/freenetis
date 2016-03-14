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
 * @author David Raška
 */
$upgrade_sql['1.2.0~alpha30'] = array
(
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(
		NULL,
		'First notification of not paid invoice',
		'This is first notification. Please pay invoice(s) otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		21,
		NULL,
		1
	);",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(
		NULL,
		'Second notification of not paid invoice',
		'This is second notification. Please pay invoice(s) otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		22,
		NULL,
		1
	);",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(
		NULL,
		'Third notification of not paid invoice',
		'This is third notification. Please pay invoice otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		'Please pay invoice {invoice_nr} to bank account {account_nr} otherwise your services will be stopped.',
		23,
		NULL,
		1
	);",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(
		NULL,
		'Last notification of not paid invoice',
		'This is last notification. Your services has been stopped.',
		'Your internet services has been cancelled due to you haven\'t paid invoice {invoice_nr}.',
		'Your internet services has been cancelled due to you haven\'t paid invoice {invoice_nr}.',
		24,
		NULL,
		1
	);",

	"ALTER TABLE `invoices` ADD `notification_count` TINYINT NOT NULL;",

	"INSERT INTO `axo` (`id`, `section_value`, `value`, `name`)
		SELECT MAX(`id`)+1, 'Notifications_Controller', 'invoices', 'Invoices notification' FROM `axo`;",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES
		(38, 'Notifications_Controller', 'invoices');"
	
); // end of $upgrade_sql['1.2.0~alpha30']