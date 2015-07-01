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
 * Added table email_queues_invoices to save history of sended e-mails with invoices
 * 
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha20'] = array
(
	"CREATE TABLE IF NOT EXISTS `email_queues_invoices` (
		`email_queue_id` int(11) NOT NULL,
		`invoice_id` int(11) NOT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `email_queues_invoices`
		ADD INDEX (`email_queue_id`);",
	
	"ALTER TABLE `email_queues_invoices`
		ADD INDEX (`invoice_id`);",
	
	"ALTER TABLE `email_queues_invoices`
		ADD FOREIGN KEY (`email_queue_id`)
		REFERENCES `email_queues` (`id`)
		ON DELETE CASCADE ON UPDATE RESTRICT;",

	"ALTER TABLE `email_queues_invoices`
		ADD FOREIGN KEY (`invoice_id`)
		REFERENCES `invoices` (`id`)
		ON DELETE CASCADE ON UPDATE RESTRICT;",
	
	"INSERT INTO email_queues_invoices
		SELECT eq.id, i.id
		FROM invoices i
		JOIN email_queues eq ON SUBSTRING_INDEX(subject,' ',-1) = invoice_nr
		JOIN email_queues_attachments eqa ON eqa.email_queue_id = eq.id",
	
); // end of $upgrade_sql['1.2.0~alpha20']