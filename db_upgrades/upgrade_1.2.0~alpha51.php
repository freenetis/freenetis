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
 * Made OKU code generator for member X fee
 *
 * @author Jakub Juracka
 */
$upgrade_sql['1.2.0~alpha51'] = array
(
	"ALTER TABLE `members_fees` ADD `oku_code` VARCHAR(14) NULL DEFAULT NULL AFTER `phone_group_id`;",
	"ALTER TABLE `members_fees` ADD INDEX (`oku_code`);",
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(DEFAULT, 'Zpráva s (OKU) kódem pro změnu poskytovatele', NULL, 
	'<p>Vážený člene sdružení,</p><p>na základě vašeho požadavku vám zasíláme váš <strong>Ověřovací kód zákazníka</strong> (OKU). Platnost tohoto kódu není nijak omezená a je možné ho využít kdykoliv po dobu trvání vašeho smluvního závazku.  </p><p><strong>Váš OKU kód</strong>: {oku_code}</p><p>S pozdravem,<br />podpora Unartel s.r.o.. </p>', 
	'Vazeny clene sdruzeni, na zaklade vaseho pozadavku vam zasilame vas Overovaci kod zakaznika (OKU), ktery je mozne vyuzit kdykoliv po dobu trvani vaseho smluvniho zavazku: {oku_code}. S pozdravem, podpora Unartel s.r.o..', 
	33, 0, 0);",
); // end of $upgrade_sql['1.2.0~alpha50']
