<?php
echo '<?xml version="' . $const['version'] . '" encoding="' . $const['encoding'] . '"?>';
echo '<Invoice xmlns="' . $const['namespace'] . '" version="' . $const['isdoc_version'] . '">';
?>

<DocumentType>1</DocumentType>
<ID><?php echo $invoice->invoice_nr ?></ID>
<UUID><?php echo $const['guid'] ?></UUID>
<IssuingSystem><?php echo Settings::get('title') ?></IssuingSystem>
<IssueDate><?php echo $invoice->date_inv ?></IssueDate>
<TaxPointDate><?php echo $invoice->date_vat ?></TaxPointDate>
<VATApplicable><?php echo $invoice->vat ? 'true' : 'false' ?></VATApplicable>
<Note><?php echo $invoice->note; ?></Note>
<?php if (!empty($invoice->order_nr)) { ?>
  <OrderReferences>
    <OrderReference>
      <SalesOrderID/>
      <ExternalOrderID><?php echo $invoice->order_nr ?></ExternalOrderID>
      <IssueDate><?php echo $invoice->date_inv ?></IssueDate>
    </OrderReference>
  </OrderReferences>
<?php } ?>
<LocalCurrencyCode><?php echo $invoice->currency ?></LocalCurrencyCode>
<CurrRate>1</CurrRate>
<RefCurrRate>1</RefCurrRate>
<AccountingSupplierParty>
	<Party>
<?php if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED) { ?>
	<PartyIdentification>	
		<ID><?php echo $invoice->assoc_organization_identifier ?></ID>
	</PartyIdentification>
	<PartyName>
		<Name><?php echo $invoice->assoc_name ?></Name>
	</PartyName>
	<PostalAddress>
		<StreetName><?php echo $invoice->assoc_street ?></StreetName>	
		<BuildingNumber><?php echo $invoice->assoc_street_number ?></BuildingNumber>
		<CityName><?php echo $invoice->assoc_town ?></CityName>
		<PostalZone><?php echo $invoice->assoc_zip_code ?></PostalZone>
		<Country>
		<IdentificationCode><?php echo $invoice->assoc_country->country_iso ?></IdentificationCode>
		<Name><?php echo $invoice->assoc_country->country_name ?></Name>
		</Country>
	</PostalAddress>
<?php	if ($invoice->vat) { ?>
	<PartyTaxScheme>
		<CompanyID><?php echo $invoice->assoc_vat_organization_identifier ?></CompanyID>
		<TaxScheme>VAT</TaxScheme>
	</PartyTaxScheme>
<?php	} ?>
	<Contact>
		<Telephone><?php echo $invoice->assoc_phone_number ?></Telephone>
		<ElectronicMail><?php echo $invoice->assoc_email ?></ElectronicMail>
	</Contact>
<?php	} else { ?>
	<PartyIdentification>	
		<ID><?php echo $invoice->partner_organization_identifier ?></ID>
	</PartyIdentification>
	<PartyName>
		<Name><?php echo !empty($invoice->partner_company) ? 
								$invoice->partner_company : 
								$invoice->partner_name ?></Name>
	</PartyName>
	<PostalAddress>
		<StreetName><?php echo $invoice->partner_street ?></StreetName>	
		<BuildingNumber><?php echo $invoice->partner_street_number ?></BuildingNumber>
		<CityName><?php echo $invoice->partner_town ?></CityName>
		<PostalZone><?php echo $invoice->partner_zip_code ?></PostalZone>
		<Country>
		<IdentificationCode><?php echo $invoice->partner_country->country_iso ?></IdentificationCode>
		<Name><?php echo $invoice->partner_country->country_name ?></Name>
		</Country>
	</PostalAddress>
<?php	if ($invoice->vat) { ?>
	<PartyTaxScheme>
		<CompanyID><?php echo $invoice->partner_vat_organization_identifier ?></CompanyID>
		<TaxScheme>VAT</TaxScheme>
	</PartyTaxScheme>
<?php	} ?>
	<Contact>
<?php	if (!empty($invoice->partner_company)) {?>
		<Name><?php echo $invoice->partner_name ?></Name>
<?php	} ?>
		<Telephone><?php echo $invoice->partner_phone_number ?></Telephone>
		<ElectronicMail><?php echo $invoice->partner_email ?></ElectronicMail>
	</Contact>
<?php	} ?>
	</Party>
</AccountingSupplierParty>
<AccountingCustomerParty>
	<Party>
<?php	if ($invoice->invoice_type == Invoice_Model::TYPE_RECEIVED) {?>
	<PartyIdentification>	
		<ID><?php echo $invoice->assoc_organization_identifier ?></ID>
	</PartyIdentification>
	<PartyName>
		<Name><?php echo $invoice->assoc_name ?></Name>
	</PartyName>
	<PostalAddress>
		<StreetName><?php echo $invoice->assoc_street ?></StreetName>	
		<BuildingNumber><?php echo $invoice->assoc_street_number ?></BuildingNumber>
		<CityName><?php echo $invoice->assoc_town ?></CityName>
		<PostalZone><?php echo $invoice->assoc_zip_code ?></PostalZone>
		<Country>
		<IdentificationCode><?php echo $invoice->assoc_country->country_iso ?></IdentificationCode>
		<Name><?php echo $invoice->assoc_country->country_name ?></Name>
		</Country>
	</PostalAddress>
<?php	if ($invoice->vat) { ?>
	<PartyTaxScheme>
		<CompanyID><?php echo $invoice->assoc_vat_organization_identifier ?></CompanyID>
		<TaxScheme>VAT</TaxScheme>
	</PartyTaxScheme>
<?php	} ?>
	<Contact>
		<Telephone><?php echo $invoice->assoc_phone_number ?></Telephone>
		<ElectronicMail><?php echo $invoice->assoc_email ?></ElectronicMail>
	</Contact>
<?php	} else { ?>
	<PartyIdentification>	
		<ID><?php echo $invoice->partner_organization_identifier ?></ID>
	</PartyIdentification>
	<PartyName>
		<Name><?php echo !empty($invoice->partner_company) ? 
								$invoice->partner_company : 
								$invoice->partner_name ?></Name>
	</PartyName>
	<PostalAddress>
		<StreetName><?php echo $invoice->partner_street ?></StreetName>	
		<BuildingNumber><?php echo $invoice->partner_street_number ?></BuildingNumber>
		<CityName><?php echo $invoice->partner_town ?></CityName>
		<PostalZone><?php echo $invoice->partner_zip_code ?></PostalZone>
		<Country>
		<IdentificationCode><?php echo $invoice->partner_country->country_iso ?></IdentificationCode>
		<Name><?php echo $invoice->partner_country->country_name ?></Name>
		</Country>
	</PostalAddress>
<?php	if ($invoice->vat) { ?>
	<PartyTaxScheme>
		<CompanyID><?php echo $invoice->partner_vat_organization_identifier ?></CompanyID>
		<TaxScheme>VAT</TaxScheme>
	</PartyTaxScheme>
<?php	} ?>
	<Contact>
<?php	if (!empty($invoice->partner_company)) {?>
		<Name><?php echo $invoice->partner_name ?></Name>
<?php	} ?>
		<Telephone><?php echo $invoice->partner_phone_number ?></Telephone>
		<ElectronicMail><?php echo $invoice->partner_email ?></ElectronicMail>
	</Contact>
<?php } ?>
	</Party>
</AccountingCustomerParty>
<InvoiceLines>
<?php
foreach ($invoice->invoice_items as $item) { 
	$price_vat = money::get_price_with_vat($item->price,
											$item->vat_included,
											$item->vat_rate->vat_rate,
											$invoice->discount);
	$price = money::get_price($item->price,
								$item->vat_included,
								$item->vat_rate->vat_rate,
								$invoice->discount);
	$total_price_vat = money::get_price_with_vat($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate,
													$invoice->discount);
	$total_price = money::get_price($item->price * $item->quantity,
									$item->vat_included,
									$item->vat_rate->vat_rate,
									$invoice->discount);
?>
	<InvoiceLine>
	<ID><?php echo $item->code ?></ID>
	<InvoicedQuantity unitCode="ks"><?php echo $item->quantity ?></InvoicedQuantity>
	<LineExtensionAmount><?php echo $total_price ?></LineExtensionAmount>
<?php if($invoice->discount != 0) {?>
	<LineExtensionAmountBeforeDiscount>
		<?php echo money::get_price($item->price,
										$item->vat_included,
										$item->vat_rate->vat_rate) ?>
	</LineExtensionAmountBeforeDiscount>
<?php } ?>
	<LineExtensionAmountTaxInclusive><?php echo $total_price_vat ?></LineExtensionAmountTaxInclusive>
<?php if($invoice->discount != 0) {?>
	<LineExtensionAmountTaxInclusiveBeforeDiscount>
		<?php echo money::get_price_with_vat($item->price,
												$item->vat_included,
												$item->vat_rate->vat_rate) ?>
	</LineExtensionAmountTaxInclusiveBeforeDiscount>
<?php } ?>
	<LineExtensionTaxAmount><?php echo ($total_price_vat - $total_price) ?></LineExtensionTaxAmount>
	<UnitPrice><?php echo $price ?></UnitPrice>
	<UnitPriceTaxInclusive><?php echo $price_vat ?></UnitPriceTaxInclusive>
	<ClassifiedTaxCategory>
		<Percent><?php echo $item->vat_rate->vat_rate_perc ?></Percent>
		<VATCalculationMethod><?php echo $const['vat_method'] ?></VATCalculationMethod>
	</ClassifiedTaxCategory>
	<Item>
		<Description><?php echo $item->name ?></Description>
	</Item>
	</InvoiceLine>
<?php } ?>
</InvoiceLines>
<TaxTotal>
<?php
	$prices = Invoices_Controller::get_prices($invoice->id);
	
	foreach ($prices['vat_rates'] as $type => $vat_rate) { 
?>
	<TaxSubTotal>
	<TaxableAmount><?php echo $vat_rate['price'] ?></TaxableAmount>
	<TaxInclusiveAmount><?php echo $vat_rate['price_vat'] ?></TaxInclusiveAmount>
	<TaxAmount><?php echo $vat_rate['vat'] ?></TaxAmount>
	<AlreadyClaimedTaxableAmount>0</AlreadyClaimedTaxableAmount>
	<AlreadyClaimedTaxAmount>0</AlreadyClaimedTaxAmount>
	<AlreadyClaimedTaxInclusiveAmount>0</AlreadyClaimedTaxInclusiveAmount>
	<DifferenceTaxableAmount><?php echo $vat_rate['price'] ?></DifferenceTaxableAmount>
	<DifferenceTaxAmount><?php echo $vat_rate['vat'] ?></DifferenceTaxAmount>
	<DifferenceTaxInclusiveAmount><?php echo $vat_rate['price_vat'] ?></DifferenceTaxInclusiveAmount>
	<TaxCategory>
		<Percent><?php echo $vat_rate['vat_rate_perc'] ?></Percent>
	</TaxCategory>
	</TaxSubTotal>
<?php }
	
	$total_rounded_price = Invoice_Model::get_rounded_price($invoice->get_total_price_vat(), $invoice->rounding_type);
	?>
	<TaxAmount><?php echo $invoice->get_total_vat() ?></TaxAmount>
</TaxTotal>

<LegalMonetaryTotal>
	<TaxExclusiveAmount><?php echo $invoice->get_total_price() ?></TaxExclusiveAmount>
	<TaxInclusiveAmount><?php echo $invoice->get_total_price_vat() ?></TaxInclusiveAmount>
	<AlreadyClaimedTaxExclusiveAmount>0</AlreadyClaimedTaxExclusiveAmount>
	<AlreadyClaimedTaxInclusiveAmount>0</AlreadyClaimedTaxInclusiveAmount>
	<DifferenceTaxExclusiveAmount><?php echo $invoice->get_total_price() ?></DifferenceTaxExclusiveAmount>
	<DifferenceTaxInclusiveAmount><?php echo $invoice->get_total_price_vat() ?></DifferenceTaxInclusiveAmount>
	<PayableRoundingAmount><?php echo round($total_rounded_price - $invoice->get_total_price_vat(), 2) ?></PayableRoundingAmount>
	<PaidDepositsAmount>0</PaidDepositsAmount>
	<PayableAmount><?php echo $total_rounded_price ?></PayableAmount>
</LegalMonetaryTotal>

<PaymentMeans>
	<Payment>
		<PaidAmount><?php echo ($invoice->payment_method == Invoice_Model::PM_TRANSFER ||
								$invoice->payment_method == Invoice_Model::PM_CARD) ?
								$total_price_vat : ceil($total_price_vat) ?></PaidAmount>
	<?php switch ($invoice->payment_method)
	{
		case Invoice_Model::PM_CASH:
			echo '<PaymentMeansCode>10</PaymentMeansCode>';
			break;
		case Invoice_Model::PM_CARD:
			echo '<PaymentMeansCode>48</PaymentMeansCode>';
			break;
		case Invoice_Model::PM_TRANSFER:
			echo '<PaymentMeansCode>42</PaymentMeansCode>';
			break;
		case Invoice_Model::PM_COD:
			echo '<PaymentMeansCode>50</PaymentMeansCode>';
			break;
		case Invoice_Model::PM_CHEQUE:
			echo '<PaymentMeansCode>20</PaymentMeansCode>';
			break;
		case Invoice_Model::PM_POSTAL_ORDER:
			echo '<PaymentMeansCode>42</PaymentMeansCode>';
			break;
		default:
			echo '</PaymentMeansCode>';
	}
	?>

	<Details>
		<PaymentDueDate><?php echo $invoice->date_due ?></PaymentDueDate>
<?php 		$account_nr = null;
			$bank_code = null;

			if (!empty($invoice->account_nr))
				@list($account_nr, $bank_code) = explode('/', $invoice->account_nr);
?>
			<ID><?php echo $account_nr ?></ID>
			<BankCode><?php echo $bank_code ?></BankCode>
			<Name/>
			<IBAN/>
			<BIC/>
			<VariableSymbol><?php if(!empty($invoice->var_sym))echo $invoice->var_sym; ?></VariableSymbol>
<?php if ($invoice->payment_method == Invoice_Model::PM_TRANSFER ||
			$invoice->payment_method == Invoice_Model::PM_POSTAL_ORDER)
		{ 	?>
			<ConstantSymbol><?php if(!empty($invoice->con_sym)) echo str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT); ?></ConstantSymbol>
			<SpecificSymbol><?php if(!empty($invoice->spec_sym)) echo $invoice->spec_sym; ?></SpecificSymbol>
<?php	} ?>
	</Details>
	</Payment>
</PaymentMeans>
</Invoice>