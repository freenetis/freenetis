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
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha42'] = array
(
    "ALTER TABLE `phone_invoices` CHANGE `variable_symbol` `variable_symbol` BIGINT(11) NULL DEFAULT NULL;",
	"ALTER TABLE `phone_invoices` CHANGE `specific_symbol` `specific_symbol` BIGINT(11) NULL DEFAULT NULL;",
	"ALTER TABLE `phone_invoices` ADD `type` INT(11) NULL DEFAULT NULL AFTER `id`;",
	
	"INSERT INTO `config` (`name`, `value`) VALUES ('voipex_api_remote_server_address', 'https://restapi.ipex.cz');",
	"INSERT INTO `config` (`name`, `value`) VALUES ('voipex_api_remote_server_login', 'profreenetis');",
	"INSERT INTO `config` (`name`, `value`) VALUES ('voipex_api_remote_server_password', 'ysNi8CKLXq');",
	
	"ALTER TABLE `members_fees` ADD `minimal_invoice_amount` INT(11) NULL DEFAULT NULL AFTER `invoicing_with_number`, ADD `minimal_fulfilment_amount` INT(11) NULL DEFAULT NULL AFTER `minimal_invoice_amount`;"
	
); // end of $upgrade_sql['1.2.0~alpha42']
