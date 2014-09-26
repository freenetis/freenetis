<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-04-24 11:08:10 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/transfers.php na řádce 2952   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 11:11:26 -- error: Nezachycená PHP Error: Object of class Invoice_Model could not be converted to int v souboru application/controllers/transfers.php na řádce 2653   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 13:12:46 -- error: Nezachycená PHP Error: Trying to get property of non-object v souboru application/controllers/transfers.php na řádce 2142   URL: cs/invoice_items/add/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 13:26:10 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near '?
				) ta
				LEFT JOIN (
					SELECT id, name, account_attribute_id
					F' at line 18 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/transfers/show_by_invoice/12?path_qsurl=invoices%2Fshow%2F12&noredirect=1

2014-04-24 13:26:14 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near '?
				) ta
				LEFT JOIN (
					SELECT id, name, account_attribute_id
					F' at line 18 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/transfers/show_by_invoice/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 16:26:13 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot delete or update a parent row: a foreign key constraint fails (`freenetis`.`invoices`, CONSTRAINT `invoices_ibfk_5` FOREIGN KEY (`rounding_transfer_id`) REFERENCES `transfers` (`id`)) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 16:31:02 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot delete or update a parent row: a foreign key constraint fails (`freenetis`.`invoices`, CONSTRAINT `invoices_ibfk_5` FOREIGN KEY (`rounding_transfer_id`) REFERENCES `transfers` (`id`)) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 16:41:28 -- error: Nezachycená PHP Error: Undefined variable: transfer_id v souboru application/controllers/transfers.php na řádce 2839   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

2014-04-24 16:46:15 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Cannot add or update a child row: a foreign key constraint fails (`freenetis`.`accounts`, CONSTRAINT `accounts_ibfk_2` FOREIGN KEY (`account_attribute_id`) REFERENCES `account_attributes` (`id`)) v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/edit/12?path_qsurl=invoices%2Fshow%2F12

