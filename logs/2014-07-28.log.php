<?php defined('SYSPATH') or die('No direct script access.'); ?>

2014-07-28 9:23:35 -- error: Nezachycená PHP Error: Missing argument 1 for Invoices_Controller::show_by_member(), called in /var/www/freenetis/system/core/Kohana.php on line 341 and defined v souboru application/controllers/invoices.php na řádce 218   URL: cs/invoices/show_by_member

2014-07-28 9:31:24 -- error: Nezachycená Kohana_Database_Exception: Chyba v SQL dotazu - Unknown column 'type' in 'where clause' v souboru system/libraries/drivers/Database/Mysql.php na řádce 374   URL: cs/invoices/show_by_member/3063

2014-07-28 9:31:50 -- error: Nezachycená PHP Error: Undefined property: stdClass::$invoice_type v souboru application/helpers/callback.php na řádce 1169   URL: cs/invoices/show_by_member/3063

2014-07-28 9:45:35 -- error: PHP fatal error in file /var/www/freenetis/application/controllers/transfers.php on line 408 with error: Call to undefined method Voip_sip_Model::get_provider()   URL: cs/transfers/show_by_account/1?path_qsurl=invoices%2Fshow_by_member%2F3063

2014-07-28 14:56:16 -- error: PHP fatal error in file /var/www/freenetis/application/libraries/voip/Nfx_Voip.php on line 678 with error: Class Nfx_Voip contains 1 abstract method and must therefore be declared abstract or implement the remaining methods (Abstract_Voip::recharge_credit)   URL: cs/settings/voip

