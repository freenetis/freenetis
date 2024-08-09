<<<<<<< HEAD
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
 * Improvement of Watcher model
 * 
 * @author Jakub Juračka
 */
$upgrade_sql['1.2.0~alpha20'] = array
(
	"ALTER TABLE `watchers` CHANGE `user_id` `aro_id` INT(11) NOT NULL;",
	"ALTER TABLE `watchers` ADD `aro_type` INT NOT NULL DEFAULT '1' AFTER `aro_id`;",
	"ALTER TABLE `watchers` DROP FOREIGN KEY `watchers_ibfk_1`;",

	"INSERT INTO `messages` (`id`, `name`, `text`, `email_text`, `sms_text`, `type`, `self_cancel`, `ignore_whitelist`) VALUES
	(DEFAULT, 'New ticket added', '', '<p>Právě byl v systému Freenetis vytvořen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 21, 1, 0),
	(DEFAULT, 'Ticket edited', '', '<p>Právě byl změnen tiket (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Nový stav tiketu:</span></p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa</strong>: {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p><strong><span><span style=\"color: #ff0000;\">Předchozí stav</span><span>,</span></span> <span style=\"color: #339966;\">Nový stav</span>, Nezměněno</strong></p>\n<p> </p>', NULL, 22, 1, 0),
	(DEFAULT, 'Ticket added comment', '', '<p>Právě byl přidán komentář k tiketu (<strong>{ticket_id}</strong>) v systému Freenetis uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Nový komentář:</strong></p>\n<p>{new_comment}</p>\n<p> </p>\n<hr />\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Detail tiketu: </span></p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Adresa:</strong> {address}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{ticket_anchor}</p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>\n<p> </p>\n<p> </p>', NULL, 23, 1, 0),
	(DEFAULT, 'Ticket technician notification', '', '<p>Právě Vám byl v systému Freenetis přiřazen nový tiket uživatelem <strong>{user}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {name}</p>\n<p><strong>Kontaktní informace:</strong> {contact}</p>\n<p><strong>Typ: </strong>{type}</p>\n<p><strong>Komentář: </strong>{comment}</p>\n<p><strong>Priorita:</strong> {priority}</p>\n<p><strong>Stav:</strong> {state}</p>\n<p><strong>Plánováno na:</strong> {planned_to}</p>\n<p><strong>Doba trvání práce:</strong> {duration}</p>\n<p><strong>Dokončit do:</strong> {do_until}</p>\n<p><strong>Odkaz: </strong>{link}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {techs}</p>', NULL, 24, 1, 0);"
);
