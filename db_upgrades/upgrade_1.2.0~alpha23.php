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
 * 
 * 
 * @author Filip Miskarik
 */
$upgrade_sql['1.2.0~alpha15'] = array
(	
	"CREATE TABLE `freenetis`.`tickets_files` ( `ticket_id` INT(11) NOT NULL , `file_id` INT(11) NOT NULL ) ENGINE = InnoDB;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `tickets_files` ADD FOREIGN KEY (`file_id`) REFERENCES `files`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",
	"ALTER TABLE `freenetis`.`tickets_files` ADD INDEX `ticket_id` (`ticket_id`);",
	"ALTER TABLE `freenetis`.`tickets_files` ADD INDEX `file_id` (`file_id`);",	
	"INSERT INTO `file_categories` (`id`, `name`, `type`, `file_category_id`, `created`, `creator_id`, `edited`) VALUES (NULL, 'ticket attachments', '6', NULL, CURRENT_TIMESTAMP, NULL, NULL);",
	"INSERT INTO `file_categories_permissions` (`id`, `file_category_id`, `aro_group_id`, `edit`) VALUES (NULL, '6', '32', '1');",
); // end of $upgrade_sql['1.2.0~alpha15']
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
 * Add sequences
 * 
 * @author Jan Dubina, Michal Kliment
 */
$upgrade_sql['1.2.0~alpha15'] = array
(
	// sequences
	"CREATE TABLE IF NOT EXISTS sequences
	(
		id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		name VARCHAR(100) NOT NULL,
		prefix VARCHAR(20) NOT NULL, 
		starting_value INT(11) NOT NULL DEFAULT '0',
		num_length TINYINT NOT NULL DEFAULT '5',
		active TINYINT(1) NOT NULL DEFAULT '1',
		type TINYINT(4) NOT NULL
	) ENGINE = InnoDB;",
	
	// access rights
	"INSERT INTO axo_sections (id, value, name)
		SELECT MAX(id)+1, 'Sequences_Controller', 'Manages sequences' FROM axo_sections;",

	"INSERT INTO axo (id, section_value, value, name)
		SELECT MAX(id)+1, 'Sequences_Controller', 'sequences', 'Sequences' FROM axo;",

	"INSERT INTO axo_map (acl_id, section_value, value) VALUES
		(38, 'Sequences_Controller', 'sequences');",

	"ALTER TABLE `invoices`
		ADD `sequence_id` INT(11) AFTER `member_id`,
		ADD INDEX(`sequence_id`),
		ADD CONSTRAINT `invoice_sequence`
			FOREIGN KEY (`sequence_id`)
			REFERENCES `sequences`(`id`) ON DELETE CASCADE ON UPDATE RESTRICT;",

); // end of $upgrade_sql['1.2.0~alpha12']
>>>>>>> develop
