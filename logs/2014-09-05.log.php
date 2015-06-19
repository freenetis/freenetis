<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-09-05 12:03:25 -- error: Nezachycená PHP Error: Undefined index: 26 v souboru application/controllers/invoices.php na řádce 2613   URL: cs/invoices/invoice_fees

2014-09-05 13:12:45 -- error: Nezachycená Exception: Failed to save invoice! v souboru application/controllers/invoices.php na řádce 2673   URL: cs/invoices/invoice_fees

2014-09-05 13:14:29 -- error: Nezachycená Exception: Chyba v SQL dotazu - Cannot add or update a child row: a foreign key constraint fails (`freenetis`.`invoice_items`, CONSTRAINT `invoice_items_ibfk_11` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL)Failed to save invoice! v souboru application/controllers/invoices.php na řádce 2673   URL: cs/invoices/invoice_fees

