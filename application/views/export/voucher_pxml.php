<?php
echo '<?xml version="' . $const['version'] . '" encoding="' . $const['encoding'] . '"?>';
echo '<dat:dataPack 
		xmlns:dat="' . $const['data_ns'] . 
		'" xmlns:vch="' . $const['vch_ns'] .
		'" xmlns:typ="' . $const['type_ns'] .
		'" version="' . $const['vch_ver'] .
		'" id="' . $const['id'] . 
		'" ico="' . $const['org_id'] . 
		'" application="' . $const['application'] .
		'" note="Imported from ' . $const['application'] .
		'" >';

foreach ($vouchers as $voucher) { ?>
	<dat:dataPackItem <?php echo 'version="' . $const['vch_ver'] . '" id="' . $voucher->voucher_nr . '">' ?>
		<vch:voucher <?php echo 'version="' .$const['vch_ver'] . '">' ?> 
			<vch:voucherHeader>
				<vch:voucherType><?php echo ($voucher->voucher_type == Voucher_Model::TYPE_ISSUING ? 
												'expense' : 'receipt') ?></vch:voucherType>
		<?php if (!empty($voucher->cash_pohoda)) { ?>
				<vch:cashAccount>
					<typ:ids><?php echo $voucher->cash_pohoda ?></typ:ids>
				</vch:cashAccount>
		<?php } ?>
				<vch:number>
					<typ:numberRequested><?php echo Sequences_Controller::get_shortened_number($voucher->voucher_nr, 10) ?></typ:numberRequested>
				</vch:number>
				<vch:date><?php echo $voucher->date_issued ?></vch:date>
				<vch:datePayment><?php echo $voucher->date_paid ?></vch:datePayment>
				<vch:dateTax><?php echo $voucher->date_paid ?></vch:dateTax>
		<?php if (!empty($voucher->account_pohoda)) { ?>
				<vch:accounting>
					<typ:ids><?php echo $voucher->account_pohoda ?></typ:ids>
				</vch:accounting>
		<?php } ?>
				<vch:text><?php echo $voucher->text ?></vch:text>
				<vch:partnerIdentity>
					<typ:address>
						<typ:company><?php echo $voucher->partner_company ?></typ:company>
						<typ:name><?php echo $voucher->partner_name ?></typ:name>
						<typ:city><?php echo $voucher->partner_town ?></typ:city>
						<typ:street><?php echo $voucher->partner_street . ' ' . 
												$voucher->partner_street_number ?></typ:street>
						<typ:zip><?php echo $voucher->partner_zip_code ?></typ:zip>
					</typ:address>
				</vch:partnerIdentity>
				<vch:myIdentity>
					<typ:address>
						<typ:company><?php echo $voucher->assoc_name ?></typ:company>
						<typ:city><?php echo $voucher->assoc_town ?></typ:city>
						<typ:street><?php echo $voucher->assoc_street ?></typ:street>
						<typ:number><?php echo $voucher->assoc_street_number ?></typ:number>
						<typ:zip><?php echo $voucher->assoc_zip_code ?></typ:zip>
						<typ:ico><?php echo $voucher->assoc_organization_identifier ?></typ:ico>
						<typ:dic><?php echo $voucher->assoc_vat_organization_identifier ?></typ:dic>
						<typ:phone><?php echo $voucher->assoc_phone_number ?></typ:phone>
						<typ:email><?php echo $voucher->assoc_email ?></typ:email>
					</typ:address>
				</vch:myIdentity>
			</vch:voucherHeader>
			<vch:voucherDetail>
<?php  
		$foreign_curr = $voucher->currency != Settings::get('currency');

		$voucher_item_model = new Voucher_item_Model();
		$items = $voucher_item_model->get_items_of_voucher_export($voucher->id);
		
		foreach ($items as $item)
		{
			$vat_rate = 'none';

			if ($item->type == Vat_rate_Model::FIRST_REDUCED_RATE)
				$vat_rate = 'low';
			elseif ($item->type == Vat_rate_Model::STANDARD_RATE)
				$vat_rate = 'high';
?>
			<vch:voucherItem>
				<vch:text><?php echo $item->name ?></vch:text>
				<vch:quantity><?php echo $item->quantity ?></vch:quantity>
				<vch:payVAT><?php echo ($item->vat_included ? 'true' : 'false') ?></vch:payVAT>
				<vch:rateVAT><?php echo $vat_rate ?></vch:rateVAT>
<?php		if ($foreign_curr)
			{ ?>
				<vch:foreignCurrency>
					<typ:unitPrice><?php echo $item->price ?></typ:unitPrice>
					<typ:priceSum><?php echo money::get_price_with_vat($item->price * $item->quantity,
																		$item->vat_included,
																		$item->vat_rate) ?></typ:priceVAT>
				</vch:foreignCurrency>
<?php		} else { ?>
				<vch:homeCurrency>
					<typ:unitPrice><?php echo $item->price ?></typ:unitPrice>
				</vch:homeCurrency>
<?php		} ?>
				<vch:code><?php echo $item->code ?></vch:code>
<?php	if (!empty($item->pohoda) && $item->pohoda != $voucher->account_pohoda) { ?>
				<vch:accounting>
					<typ:ids><?php echo $item->pohoda ?></typ:ids>
				</vch:accounting>
<?php		} ?>
			</vch:voucherItem>
<?php	} ?>
			</vch:voucherDetail>
		</vch:voucher>
	</dat:dataPackItem>
<?php	} ?>
</dat:dataPack>
