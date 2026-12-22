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
 * Foreign key of comments thread of request referenced table comments instead
 * of comments_threads, so the first comment of request could not be added.
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha33'] = array
(
	"ALTER TABLE `requests` DROP FOREIGN KEY `requests_ibfk_3`",

	"UPDATE `requests` SET `comments_thread_id` = NULL
	WHERE `comments_thread_id` IS NOT NULL AND `comments_thread_id` NOT IN
	(
		SELECT `id` FROM `comments_threads`
	)",

	"ALTER TABLE `requests` ADD CONSTRAINT `requests_ibfk_3`
	FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`)
	ON DELETE SET NULL",
);
