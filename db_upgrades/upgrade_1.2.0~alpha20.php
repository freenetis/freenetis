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
$upgrade_sql['1.2.0~alpha12'] = array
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
||||||| db251589
=======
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
 * - Address point contacts.
 *
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha12'] = array
(
	/* Address points contacts */
	"CREATE TABLE `address_points_contacts` (
	`address_point_id` int(10) NOT NULL,
	`contact_id` int(10) NOT NULL,
	`comment` varchar(255) COLLATE utf8_czech_ci DEFAULT NULL
	) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;",
	
	"ALTER TABLE `address_points_contacts` ADD PRIMARY KEY (`address_point_id`, `contact_id`) USING BTREE;",

	"ALTER TABLE `address_points_contacts`
		ADD CONSTRAINT `address_points_contacts_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
		ADD CONSTRAINT `address_points_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE;",
	/* Comments for contacts */
	"ALTER TABLE `users_contacts` ADD `comment` VARCHAR(255) NULL DEFAULT NULL AFTER `mail_redirection`;",
	/* Access rights for Contact of address point, system admins only */
	"INSERT INTO axo (id, section_value, value, name) SELECT MAX(id)+1, 'Address_points_Controller', 'contact', 'Contact of address point' FROM axo;",
	/* Assigned only to system administator by default */
	"INSERT INTO axo_map (acl_id, section_value, value) VALUES (38, 'Address_points_Controller', 'contact');",

	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'Address_points_contacts_Controller', 'comments');",
	"INSERT INTO `axo_map` (`acl_id`, `section_value`, `value`) VALUES ('38', 'User_contacts_Controller', 'comments')",
);
>>>>>>> develop
