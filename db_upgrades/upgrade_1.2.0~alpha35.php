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
$upgrade_sql['1.2.0~alpha35'] = array
(
	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES (DEFAULT, 'Upozornění pro administrátory na nově odeslané faktury', NULL, '<p><span style=\"color: #000000;\"><strong>Upozornění na automatické odeslání faktur</strong></span></p>\n<p><span style=\"color: #000000;\"> </span></p>\n<p><span style=\"color: #000000;\">Bylo odesláno: <strong>{sent_invoices}</strong> faktur.</span><br /><br /><span style=\"color: #000000;\">Nepodařilo se odeslat: <strong>{unsent_invoices}</strong> faktur.</span></p>', NULL, 30, 0, 0);"
); // end of $upgrade_sql['1.2.0~alpha34']
