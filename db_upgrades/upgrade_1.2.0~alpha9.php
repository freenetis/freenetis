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
 * Adds phone_bill_pays table.
 * Table stores e.g. unlimited tariff fees
 * 
 * @author David Raška <jeffraska@gmail.com>
 */
$upgrade_sql['1.2.0~alpha9'] = array
(
	"CREATE TABLE IF NOT EXISTS `phone_thirdparty_pays` (
	  `phone_invoice_user_id` int(11) NOT NULL,
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  `datetime` datetime NOT NULL COMMENT 'Payed at',
	  `price` float NOT NULL,
	  `number` varchar(15) COLLATE utf8_czech_ci NOT NULL COMMENT 'Pay to',
	  `description` varchar(200) COLLATE utf8_czech_ci DEFAULT NULL,
	  `private` tinyint(4) DEFAULT '1' COMMENT 'Was pay private?',
	  PRIMARY KEY (`id`),
	  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
	  KEY `datetime` (`datetime`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci AUTO_INCREMENT=1 ;",
	
	"ALTER TABLE `phone_thirdparty_pays`
	  ADD CONSTRAINT `phone_thirdparty_pays_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE;",
		
); // end of $upgrade_sql['1.2.0~alpha9']