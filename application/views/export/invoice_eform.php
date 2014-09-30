<?php 
echo '<?xml version="' . $const['version'] . 
		'" encoding="' . $const['encoding'] . '"?>';
echo '<eform version="' . $const['eform_version'] . '">';
echo '<invoice version="' . $const['invoice_version'] . '">';
echo '<documentTax number="' . $invoice->invoice_nr . 
		'" date="' . $invoice->date_inv . 
		'" dateTax="' . $invoice->date_vat . 
		'" dateDue="' . $invoice->date_due . 
		'" symVar="' . (!empty($invoice->var_sym) ? $invoice->var_sym : '') . 
		'" symConst="' . (!empty($invoice->con_sym) ? str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) : '') . 
		'" symSpec="' . (!empty($invoice->spec_sym) ? $invoice->spec_sym : '');
if (!empty($invoice->order_nr)) {
	echo '" numberOrder="' . $invoice->order_nr;
	echo '" dateOrder="' . $invoice->date_inv;
}
		
echo '" >' . iconv($enc['in'], $enc['out'], $invoice->note) . '</documentTax>';

foreach ($invoice->invoice_items as $item) {
	$total_item_price = money::get_price($item->price * $item->quantity,
									$item->vat_included, 
									$item->vat_rate->vat_rate,
									$invoice->discount);
	$total_item_vat = money::get_vat($item->price * $item->quantity,
								$item->vat_included, 
								$item->vat_rate->vat_rate,
								$invoice->discount);
	
	$vat_rate = 'none';
	
	if ($item->vat_rate->type == Vat_rate_Model::REDUCED_RATE)
		$vat_rate = 'low';
	elseif ($item->vat_rate->type == Vat_rate_Model::STANDARD_RATE)
		$vat_rate = 'high';
	
	echo '<invoiceItem code="' . iconv($enc['in'], $enc['out'], $item->code) . 
			'" quantity="' . iconv($enc['in'], $enc['out'], $item->quantity) .
			'" unit="ks' .
			'" price="' . $item->price . 
			'" payVAT="' . ($item->vat_included ? 'yes' : 'no') . 
			'" rateVAT="' . iconv($enc['in'], $enc['out'], $vat_rate) .
			'" priceSum="' . $total_item_price . 
			'" priceSumVAT="' . $total_item_vat . 
			'">' . iconv($enc['in'], $enc['out'], $item->name) . '</invoiceItem>';
}

$prices = Invoices_Controller::get_prices($invoice->id);

echo '<pricesTax priceHigh="' . $prices['vat_rates'][Vat_rate_Model::STANDARD_RATE]['price'] .
		'" priceHighVAT="' . $prices['vat_rates'][Vat_rate_Model::STANDARD_RATE]['vat'] .
		'" priceLow="' . $prices['vat_rates'][Vat_rate_Model::REDUCED_RATE]['price'] . 
		'" priceLowVAT="' . $prices['vat_rates'][Vat_rate_Model::REDUCED_RATE]['vat'] . 
		'" priceNone="' . $prices['vat_rates'][Vat_rate_Model::ZERO_RATE]['price'];

$total_price_rounded = Invoices_Controller::round_price($prices['total']['price_vat'], $invoice->rounding_type);

echo '" priceRound="' . round($total_price_rounded - $prices['total']['price_vat'], 2) . 
		'" roundingVAT="none" roundingDocument="';

switch ($invoice->rounding_type) {
	case Invoice_Model::RT_MATH2ONE:
		echo 'math2one';
		break;
	case Invoice_Model::RT_MATH2HALF:
		echo 'math2half';
		break;
	case Invoice_Model::RT_MATH2TENTH:
		echo 'math2tenth';
		break;
	case Invoice_Model::RT_UP2ONE:
		echo 'up2one';
		break;
	case Invoice_Model::RT_UP2HALF:
		echo 'up2half';
		break;
	case Invoice_Model::RT_UP2TENTH:
		echo 'up2tenth';
		break;
	case Invoice_Model::RT_DOWN2ONE:
		echo 'down2one';
		break;
	case Invoice_Model::RT_DOWN2HALF:
		echo 'down2half';
		break;
	case Invoice_Model::RT_DOWN2TENTH:
		echo 'down2tenth';
		break;		
	default:
		echo 'none';
		break;
}

echo '"/>';

?>
<supplier>
<?php if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED) { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->assoc_name) ?></company>
	<name></name>
	<street><?php echo iconv($enc['in'], $enc['out'], 
								$invoice->assoc_street . ' ' . 
								$invoice->assoc_street_number) ?></street>
	<city><?php echo iconv($enc['in'], $enc['out'], $invoice->assoc_town) ?></city>
	<psc><?php echo $invoice->assoc_zip_code ?></psc>
	<ico><?php echo $invoice->assoc_organization_identifier ?></ico>
	<dic><?php echo $invoice->assoc_vat_organization_identifier ?></dic>
	<tel><?php echo $invoice->assoc_phone_number ?></tel>
	<fax></fax>
	<email><?php echo $invoice->assoc_email ?></email>
	<remark></remark>
<?php } else { 
	if (empty($invoice->partner_company)) { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_name) ?></company>
	<name></name>
<?php } else { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_company) ?></company>
	<name><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_name) ?></name>
<?php } ?>
	<street><?php echo iconv($enc['in'], $enc['out'], 
								$invoice->partner_street . ' ' . 
								$invoice->partner_street_number) ?></street>
	<city><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_town) ?></city>
	<psc><?php echo $invoice->partner_zip_code ?></psc>
	<ico><?php echo $invoice->partner_organization_identifier ?></ico>
	<dic><?php echo $invoice->partner_vat_organization_identifier ?></dic>
	<tel><?php echo $invoice->partner_phone_number ?></tel>
	<fax></fax>
	<email><?php echo $invoice->partner_email ?></email>
	<remark></remark>
<?php } ?>
</supplier>
<customer>
<?php if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED) { 
		if (empty($invoice->partner_company)) { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_name) ?></company>
	<name></name>
<?php } else { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_company) ?></company>
	<name><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_name) ?></name>
<?php } ?>
	<street><?php echo iconv($enc['in'], $enc['out'], 
								$invoice->partner_street . ' ' . 
								$invoice->partner_street_number) ?></street>
	<city><?php echo iconv($enc['in'], $enc['out'], $invoice->partner_town) ?></city>
	<psc><?php echo $invoice->partner_zip_code ?></psc>
	<ico><?php echo $invoice->partner_organization_identifier ?></ico>
	<dic><?php echo $invoice->partner_vat_organization_identifier ?></dic>
	<tel><?php echo $invoice->partner_phone_number ?></tel>
	<fax></fax>
	<email><?php echo $invoice->partner_email ?></email>
	<remark></remark>
<?php } else { ?>
	<company><?php echo iconv($enc['in'], $enc['out'], $invoice->assoc_name) ?></company>
	<name></name>
	<street><?php echo iconv($enc['in'], $enc['out'], 
								$invoice->assoc_street . ' ' . 
								$invoice->assoc_street_number) ?></street>
	<city><?php echo iconv($enc['in'], $enc['out'], $invoice->assoc_town) ?></city>
	<psc><?php echo $invoice->assoc_zip_code ?></psc>
	<ico><?php echo $invoice->assoc_organization_identifier ?></ico>
	<dic><?php echo $invoice->assoc_vat_organization_identifier ?></dic>
	<tel><?php echo $invoice->assoc_phone_number ?></tel>
	<fax></fax>
	<email><?php echo $invoice->assoc_email ?></email>
	<remark></remark>
<?php } ?>
</customer>
<?php	
	$account_nr = null;
	$bank_code = null;
	
	if (!empty($invoice->account_nr))
		@list($account_nr, $bank_code) = explode('/', $invoice->account_nr);

	switch ($invoice->payment_method) {
		case Invoice_Model::PM_CASH:
			$payment_method = 'cash';
			break;
		case Invoice_Model::PM_CARD:
			$payment_method = 'creditcard';
			break;
		case Invoice_Model::PM_TRANSFER:
			$payment_method = 'draft';
			break;
		case Invoice_Model::PM_COD:
			$payment_method = 'delivery';
			break;
		case Invoice_Model::PM_CHEQUE:
			$payment_method = 'cheque';
			break;
		case Invoice_Model::PM_POSTAL_ORDER:
			$payment_method = 'postal';
			break;
		default:
			$payment_method = '';
			break;
}
	
echo '<payment payType="' . $payment_method .
		'" payVAT="' . ($invoice->vat ? 'yes' : 'no') . 
		'" accountNo="' . $account_nr . 
		'" bankCode="' . $bank_code . 
		'"></payment>';
?>
</invoice>
</eform>