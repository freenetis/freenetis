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
$upgrade_sql['1.2.0~alpha45'] = array
(
    "INSERT INTO `invoice_templates` (`id`, `name`, `invoices`, `sup_company`, `sup_name`, `sup_street`, `sup_street_number`, `sup_town`, `sup_zip_code`, `sup_country`, `sup_organization_identifier`, `sup_vat_organization_identifier`, `sup_phone_number`, `sup_email`, `cus_company`, `cus_name`, `cus_street`, `cus_street_number`, `cus_town`, `cus_zip_code`, `cus_country`, `cus_organization_identifier`, `cus_vat_organization_identifier`, `cus_phone_number`, `cus_email`, `org_id`, `invoice_nr`, `invoice_type`, `invoice_type_issued`, `payment_method`, `account_nr`, `var_sym`, `con_sym`, `spec_sym`, `date_inv`, `date_due`, `date_vat`, `vat`, `order_nr`, `price`, `currency`, `note`, `prices`, `vat_rate_perc`, `price_none`, `price_low`, `price_low_vat`, `price_high`, `price_high_vat`, `rounding_type`, `rounding_amount`, `items`, `item_name`, `item_code`, `item_quantity`, `item_price`, `item_vat`, `charset`, `namespace`, `type`, `export`, `export_group`, `export_assoc_only`, `import`, `export_method`, `begin_tag`, `end_tag`) VALUES (NULL, 'Detailed listing PDF', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '7', '1', '0', '0', '0', 'detailed_listing_pdf', NULL, NULL);"
); // end of $upgrade_sql['1.2.0~alpha42']
