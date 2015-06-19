<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-04-25 11:33:43 -- error: Nezachycená PHP Error: Undefined variable: transfer_id v souboru application/controllers/transfers.php na řádce 2551   URL: cs/invoices/edit/13?path_qsurl=invoices%2Fshow%2F13

2014-04-25 11:50:42 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/transfers.php na řádce 2324   URL: cs/invoice_items/edit/84?path_qsurl=invoices%2Fshow%2F13

2014-04-25 11:53:31 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/transfers.php na řádce 2324   URL: cs/invoice_items/edit/84?path_qsurl=invoices%2Fshow%2F13

2014-04-25 12:03:39 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot add or update a child row: a foreign key constraint fails (`freenetis`.`invoice_items_transfers`, CONSTRAINT `invoice_items_transfers_ibfk_2` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE CASCADE) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/13?path_qsurl=invoices%2Fshow%2F13

2014-04-25 13:30:02 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot add or update a child row: a foreign key constraint fails (`freenetis`.`invoice_items_transfers`, CONSTRAINT `invoice_items_transfers_ibfk_2` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE CASCADE) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/13?path_qsurl=invoices%2Fshow%2F13

2014-04-25 14:04:33 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot add or update a child row: a foreign key constraint fails (`freenetis`.`invoice_items_transfers`, CONSTRAINT `invoice_items_transfers_ibfk_2` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE CASCADE) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/14?path_qsurl=invoices%2Fshow%2F14

