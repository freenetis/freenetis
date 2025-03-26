<?php
echo '<?xml version="' . $const['version'] . '" encoding="' . $const['encoding'] . '"?>';
echo '<dat:dataPack id="' . $const['id'] .
		'" ico="' . $const['org_id'] .
		'" application="' . $const['application'] .
		'" version="' . $const['invoice_ver'] .
		'" note="Imported from ' . $const['application'] .
		'" xmlns:dat="' . $const['data_ns'] .
		'" xmlns:inv="' . $const['invoice_ns'] .
		'" xmlns:typ="' . $const['type_ns'] .
		'" >';
?>

<?php
foreach ($invoices as $invoice)
{
	$inv = new Invoice_Model($invoice->id);
	?>
<dat:dataPackItem <?php echo 'id="DP' . $invoice->invoice_nr . '" version="' . $const['invoice_ver'] . '" '?>>
	<inv:invoice <?php echo 'version="' . $const['invoice_ver'] . '" '?>>
		<inv:invoiceHeader>
			<inv:invoiceType><?php echo $invoice->invoice_type == Invoice_Model::TYPE_RECEIVED ?
							'receivedInvoice' :
							'issuedInvoice' ?></inv:invoiceType>
			<inv:number>
				<typ:numberRequested><?php echo Sequences_Controller::get_shortened_number($invoice->invoice_nr, 10) ?></typ:numberRequested>
			</inv:number>
			<inv:symVar><?php echo $invoice->var_sym ?></inv:symVar>
			<inv:date><?php echo $invoice->date_inv ?></inv:date>
			<inv:dateTax><?php echo $invoice->date_vat ?></inv:dateTax>
			<inv:dateAccounting><?php echo $invoice->date_vat ?></inv:dateAccounting>
			<inv:dateDue><?php echo $invoice->date_due ?></inv:dateDue>
	<?php if (!empty($invoice->pohoda_accounting)) { ?>
			<inv:accounting>
				<typ:ids><?php echo $invoice->pohoda_accounting ?></typ:ids>
			</inv:accounting>
	<?php } ?>
	<?php if (!empty($invoice->pohoda_contract)) { ?>
			<inv:contract>
				<typ:ids><?php echo $invoice->pohoda_contract ?></typ:ids>
			</inv:contract>
	<?php } ?>
	<?php if (!empty($invoice->pohoda_centre)) { ?>
			<inv:centre>
				<typ:ids><?php echo $invoice->pohoda_centre ?></typ:ids>
			</inv:centre>
	<?php } ?>
			<inv:classificationVAT>
				<typ:ids>UD</typ:ids>
			</inv:classificationVAT>
			<inv:text><?php echo $invoice->text ?></inv:text>
			<inv:partnerIdentity>
				<typ:extId>
					<typ:ids><?php echo $inv->member_id ?></typ:ids>
					<typ:exSystemName><?php echo $const['application'] ?></typ:exSystemName>
				</typ:extId>
				<typ:address>
		<?php if ($invoice->invoice_type == Invoice_Model::TYPE_RECEIVED &&
					empty($invoice->partner_company)) { ?>
					<typ:company><?php echo $invoice->partner_name ?></typ:company>
					<typ:name></typ:name>
		<?php } else { ?>
					<typ:company><?php echo $invoice->partner_company ?></typ:company>
					<typ:name><?php echo $invoice->partner_name ?></typ:name>
		<?php } ?>
					<typ:city><?php echo $invoice->partner_town ?></typ:city>
					<typ:street><?php echo address::street_join($invoice->partner_street, $invoice->partner_street_number) ?></typ:street>
					<typ:zip><?php echo $invoice->partner_zip_code ?></typ:zip>
					<typ:ico><?php echo $invoice->partner_organization_identifier ?></typ:ico>
					<typ:dic><?php echo $invoice->partner_vat_organization_identifier ?></typ:dic>
					<typ:country>
						<typ:ids><?php echo $invoice->partner_country_name ?></typ:ids>
					</typ:country>
					<typ:phone><?php echo $invoice->partner_phone_number ?></typ:phone>
			<?php if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED) { ?>
					<typ:email><?php echo $invoice->partner_email ?></typ:email>
			<?php } ?>
				</typ:address>
			</inv:partnerIdentity>
			<inv:myIdentity>
				<typ:address>
					<typ:company><?php echo $invoice->assoc_name ?></typ:company>
					<typ:city><?php echo $invoice->assoc_town ?></typ:city>
					<typ:street><?php echo address::street_join($invoice->assoc_street, $invoice->assoc_street_number) ?></typ:street>
					<typ:zip><?php echo $invoice->assoc_zip_code ?></typ:zip>
					<typ:ico><?php echo $invoice->assoc_organization_identifier ?></typ:ico>
					<typ:dic><?php echo $invoice->assoc_vat_organization_identifier ?></typ:dic>
					<typ:phone><?php echo $invoice->assoc_phone_number ?></typ:phone>
					<typ:email><?php echo $invoice->assoc_email ?></typ:email>
				</typ:address>
			</inv:myIdentity>
	<?php if(!empty($invoice->order_nr) && $invoice->invoice_type == Invoice_Model::TYPE_ISSUED) { ?>
			<inv:numberOrder><?php echo $invoice->order_nr ?></inv:numberOrder>
			<inv:dateOrder><?php echo $invoice->date_inv ?></inv:dateOrder>
	<?php } ?>
<?php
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
?>
			<inv:paymentType>
				<typ:paymentType><?php echo $payment_method ?></typ:paymentType>
			</inv:paymentType>
<?php if (!empty($invoice->account_nr) && $invoice->invoice_type == Invoice_Model::TYPE_ISSUED) {
			@list($account_nr, $bank_code) =
				explode('/', $invoice->account_nr);
?>
		<inv:account>
			<typ:accountNo><?php echo $account_nr ?></typ:accountNo>
			<typ:bankCode><?php echo $bank_code ?></typ:bankCode>
		</inv:account>
<?php }
		if (!empty($invoice->con_sym)) { ?>
			<inv:symConst><?php echo str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) ?></inv:symConst>
		<?php }
		if (!empty($invoice->spec_sym) && $invoice->invoice_type == Invoice_Model::TYPE_RECEIVED) { ?>
			<inv:symSpec><?php echo $invoice->spec_sym ?></inv:symSpec>
		<?php }
			if (!empty($invoice->account_nr) && $invoice->invoice_type == Invoice_Model::TYPE_RECEIVED) {
				@list($account_nr, $bank_code) =
					explode('/', $invoice->account_nr);
		?>
			<inv:paymentAccount>
				<typ:accountNo><?php echo $account_nr ?></typ:accountNo>
				<typ:bankCode><?php echo $bank_code ?></typ:bankCode>
			</inv:paymentAccount>
		<?php } ?>
			<inv:note><?php echo str_replace("\n", "&lt;BR&gt;", $invoice->note) ?></inv:note>
			<inv:intNote>Import XML z FreenetISu.</inv:intNote>
		</inv:invoiceHeader>
		<inv:invoiceDetail>
<?php
		$foreign_curr = $invoice->currency != $const['currency'];

		$invoice_item_model = new Invoice_item_Model();
		$invoice_items = $invoice_item_model->get_items_of_invoice_export($invoice->id);

		foreach ($invoice_items as $item) {
			$total_vat = money::get_vat($item->price * $item->quantity,
										$item->vat_included,
										$item->vat_rate,
										$invoice->discount);
			$total_price_vat = money::get_price_with_vat($item->price * $item->quantity,
															$item->vat_included,
															$item->vat_rate,
															$invoice->discount);

			$vat_rate = 'none';

			if ($item->type == Vat_rate_Model::FIRST_REDUCED_RATE)
				$vat_rate = 'low';
			elseif ($item->type == Vat_rate_Model::STANDARD_RATE)
				$vat_rate = 'high';
?>

			<inv:invoiceItem>
				<inv:text><?php echo $item->name ?></inv:text>
				<inv:quantity><?php echo $item->quantity ?></inv:quantity>
				<inv:payVAT><?php echo ($item->vat_included) ? 'true' : 'false' ?></inv:payVAT>
				<inv:rateVAT><?php echo $vat_rate ?></inv:rateVAT>

	<?php	if ($foreign_curr) {?>
				<inv:foreignCurrency>
	<?php	} else { ?>
				<inv:homeCurrency>
	<?php	} ?>
					<typ:unitPrice><?php echo $item->price ?></typ:unitPrice>
					<typ:priceVAT><?php echo $total_vat ?></typ:priceVAT>
					<typ:priceSum><?php echo $total_price_vat ?></typ:priceSum>
	<?php	if ($foreign_curr) {?>
				</inv:foreignCurrency>
	<?php	} else { ?>
				</inv:homeCurrency>
	<?php	} ?>
				<inv:code><?php echo $item->code ?></inv:code>
	<?php if (!empty($item->pohoda_accounting) && $item->pohoda_accounting != $invoice->pohoda_accounting) { ?>
			<inv:accounting>
				<typ:ids><?php echo $item->pohoda_accounting ?></typ:ids>
			</inv:accounting>
	<?php } ?>
	<?php if (!empty($item->pohoda_contract) && $item->pohoda_contract != $invoice->pohoda_contract) { ?>
			<inv:contract>
				<typ:ids><?php echo $item->pohoda_contract ?></typ:ids>
			</inv:contract>
	<?php } ?>
			</inv:invoiceItem>
	<?php } ?>
		</inv:invoiceDetail>


		<inv:invoiceSummary>
<?php
		$prices = $inv->get_vat_prices();

		switch ($invoice->rounding_type) {
			case Invoice_Model::RT_MATH2ONE:
				$rd = 'math2one';
				break;
			case Invoice_Model::RT_MATH2HALF:
				$rd = 'math2half';
				break;
			case Invoice_Model::RT_MATH2TENTH:
				$rd = 'math2tenth';
				break;
			case Invoice_Model::RT_UP2ONE:
				$rd = 'up2one';
				break;
			case Invoice_Model::RT_UP2HALF:
				$rd = 'up2half';
				break;
			case Invoice_Model::RT_UP2TENTH:
				$rd = 'up2tenth';
				break;
			case Invoice_Model::RT_DOWN2ONE:
				$rd = 'down2one';
				break;
			case Invoice_Model::RT_DOWN2HALF:
				$rd = 'down2half';
				break;
			case Invoice_Model::RT_DOWN2TENTH:
				$rd = 'down2tenth';
				break;
			default:
				$rd = 'none';
				break;
		}
			?>

			<inv:roundingDocument><?php echo $rd ?></inv:roundingDocument>

<?php
		$total_price_rounded = Invoice_Model::get_rounded_price($inv->get_total_price_vat(), $invoice->rounding_type);

		if ($foreign_curr) {?>
			<inv:foreignCurrency>
				<typ:currency>
				<typ:ids><?php echo $invoice->currency ?></typ:ids>
				</typ:currency>
				<typ:priceSum><?php echo $total_price_rounded ?></typ:priceSum>
			</inv:foreignCurrency>
<?php	} else { ?>
			<inv:homeCurrency>
				<typ:priceNone><?php echo $prices[Vat_rate_Model::ZERO_RATE]['price'] ?></typ:priceNone>
				<typ:priceLow><?php echo $prices[Vat_rate_Model::FIRST_REDUCED_RATE]['price'] ?></typ:priceLow>
				<typ:priceLowVAT><?php echo $prices[Vat_rate_Model::FIRST_REDUCED_RATE]['vat'] ?></typ:priceLowVAT>
				<typ:priceLowSum><?php echo $prices[Vat_rate_Model::FIRST_REDUCED_RATE]['price_vat'] ?></typ:priceLowSum>
				<typ:priceHigh><?php echo $prices[Vat_rate_Model::STANDARD_RATE]['price'] ?></typ:priceHigh>
				<typ:priceHighVAT><?php echo $prices[Vat_rate_Model::STANDARD_RATE]['vat'] ?></typ:priceHighVAT>
				<typ:priceHighSum><?php echo $prices[Vat_rate_Model::STANDARD_RATE]['price_vat'] ?></typ:priceHighSum>
				<typ:round>
					<typ:priceRound>
						<?php echo round($total_price_rounded - $inv->get_total_price_vat(), 2) ?>
					</typ:priceRound>
				</typ:round>
			</inv:homeCurrency>
<?php	} ?>
		</inv:invoiceSummary>
	</inv:invoice>
</dat:dataPackItem>
<?php } ?>
</dat:dataPack>
