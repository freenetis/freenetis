<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-06-11 13:12:12 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near 'SELECT pg.id,			
					m.name AS member_name, 
					m.id AS member_id, 
					pg.i' at line 7 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:14:24 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Every derived table must have its own alias v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:14:43 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Unknown column 'pg.type' in 'field list' v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:20:12 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near ') AS price_private,
					piu.services_price + piu.services_tax + piu.fees_price ' at line 47 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:29:58 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Invalid use of group function v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:30:48 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near 'AS price_private
				FROM phone_invoice_users piu
				LEFT JOIN phone_invoices p' at line 52 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45?path_qsurl=phone_invoices%2Fshow_all

2014-06-11 13:47:12 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near 'services_price + services_tax + fees_price + fees_tax AS price_vat
				FROM phon' at line 5 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show_unknown_group/45?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 13:50:59 -- error: Nezachycená PHP Error: Undefined property: stdClass::$price_private v souboru application/controllers/phone_invoices.php na řádce 1012   URL: cs/phone_invoices/show_unknown_group/45?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 13:53:12 -- error: Nezachycená PHP Error: Undefined variable: total_price_vat v souboru application/views/phone_invoices/show_unknown_group.php na řádce 18   URL: cs/phone_invoices/show_unknown_group/45?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 14:52:05 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Table 'freenetis.phone_invoice' doesn't exist v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show/45

2014-06-11 14:52:33 -- error: PHP fatal error in file /var/www/freenetis/application/views/phone_invoices/show.php on line 95 with error: syntax error, unexpected $end   URL: cs/phone_invoices/show/45

2014-06-11 15:22:31 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near 'AS price_company
				FROM
				(
					SELECT piu.id, piu.transfer_id, piu.invoice' at line 4 v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show_group_details/45/2?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 15:23:04 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Unknown column 'service_price' in 'field list' v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/phone_invoices/show_group_details/45/2?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 15:37:16 -- error: Nezachycená PHP Error: Undefined property: stdClass::$service_tax v souboru application/controllers/phone_invoices.php na řádce 889   URL: cs/phone_invoices/show_group_details/45/1?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 15:37:36 -- error: Nezachycená PHP Error: Undefined property: stdClass::$services_tax v souboru application/controllers/phone_invoices.php na řádce 889   URL: cs/phone_invoices/show_group_details/45/1?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 15:38:05 -- error: Nezachycená PHP Error: Undefined variable: total_vat v souboru application/views/phone_invoices/show_group_details.php na řádce 28   URL: cs/phone_invoices/show_group_details/45/1?path_qsurl=phone_invoices%2Fshow%2F45

2014-06-11 16:11:20 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/phone_invoices.php on line 1576 with error: syntax error, unexpected '}'   URL: cs/phone_invoices/show_user_details/555?path_qsurl=phone_invoices%2Fshow_group_details%2F45%2F1

