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
 * Add index for searching of numbers of invoices in sequence
 *
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha63'] = array
(
	"ALTER TABLE `invoices` ADD INDEX `sequence_id_invoice_nr` (`sequence_id`, `invoice_nr`);",
); // end of $upgrade_sql['1.2.0~alpha63']
