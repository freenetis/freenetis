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
 * @author Michal Kliment
 */
$upgrade_sql['1.2.0~alpha44'] = array
(
    "UPDATE members_fees, config
    SET minimal_invoice_amount = value
    WHERE invoicing = 1 AND name = 'automatic_invoicing_minimum_price'",
    
    "UPDATE members_fees, config
    SET minimal_fulfilment_amount = 0
    WHERE invoicing = 1",
); // end of $upgrade_sql['1.2.0~alpha44']
