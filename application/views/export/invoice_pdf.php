<!doctype html>
<html>
	<head>
		<title><?php echo __('Invoice') ?></title>
		<STYLE type="text/css">
					body { padding: 0px; }
					p { font-size: 10px; padding: 0; margin: 0}
					table { font-size:12px; width:100%; border-collapse:collapse; }
					table.full { height: 100%; }
					td { vertical-align:top; }
					table.main { border:1px solid black; height:25cm; min-height:25cm; }
					table.main td { padding:10px 25px 5px 25px; border:1px solid black; }
					table.main td.bold { border:3px solid black; }
					table.main td.nopad { padding:10px 0px 5px 0px; }
					table.main td.nopad2 { padding: 0px; }
					table.main td.noborder { border: 0px; }
					table.main td.contractor { border: 0px; height: 161px; }
					table.main td.bank { border: 2px solid black; border-right: 0px; border-bottom: 1px solid black; height: 70px; padding-top: 2px; padding-bottom: 2px; }
					table.main td.symbol { border: 0px; height: 81px; }
					table.main td.customer { border: 2px solid black; border-bottom: 1px solid black; height: 150px; }
					table.main td.foot { padding:10px 0px 70px 25px; }
					table.main td.middle {  }
					table.in { width:7.6cm; border:none; }
					table.in td { padding:0px; border:none; }
					table.in td.right { width:50%; text-align:right; }
					table.in td.paym { width:2cm; text-align:right; }
					table.in td.date { width:2cm; border: 1px solid black; text-align:center; }
					table.in td.ba { width:2cm; padding:0px; border:none; }
					table.in td.account { width:4cm; text-align:right; border: 1px solid black; padding-right: 5px; }
					table.in td.bank { width:1.5cm; border: 1px solid black; padding-left: 5px; }
					table.in2 { height:100%; min-height:100%; }
					table.in2 td { padding:0px; border:none; }
					table.in2 td.issuer { width:1.5cm; }
					table.in2 td.text { height:100%; min-height:100%; vertical-align:bottom; }
					table.note { width:15cm; border: none; }
					table.note td { font-size: 10px; padding: 0px; border: none; }
					table.footer { width:17.96cm; border:none; }
					table.footer td { border:none; padding: 10px; }
					table.footer td.qrcode { padding: 0; text-align: center; }
					table.footer td.item { padding: 0 10px; text-align:right; }
					table.footer td.header { padding-top: 10px; }
					table.footer td.last {  padding-right: 25px; }
					table.footer td.signature { padding: 10px; }
					table.items { width:17.96cm; border:none; width: 100%}
					table.items td { border:none; padding: 1px; padding-right: 10px; text-align:right;}
					table.items td.right {  padding-right:25px; }
					table.items td.left {  padding-left:25px; text-align:left; }
					table.items td.last { border-top: 1px solid black; padding: 5px 10px 2px 0px; }
					table.items td.lastright { border-top: 1px solid black; padding:5px 25px 2px 0px; }
					table.items td.lastleft { border-top: 1px solid black; padding:5px 0px 2px 25px; text-align:left; }
					table.items td.text {  padding:10px 25px 10px 25px; text-align:left; border-top: 1px solid black; }
					table.items td.recap {  width:40%; padding:0px 0px 0px 25px; text-align:left; }
					table.head { font-size:18px; border:none; }
					table.head td.right { text-align:right; }
		</STYLE>
	</head>
	<body>
		<div style="width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">

			<!-- header -->
			<table class="head">
				<tr>
					<td>
						<b><?php echo $invoice->assoc_name ?></b>
					</td>
					<td class="right">
						<b><?php echo __('Tax invoice no') ?> <?php echo $invoice->invoice_nr ?></b>
					</td>
				</tr>
			</table>

			<!-- main table -->
			<table class="main">
				<tr>
					<td class="nopad2">
						<table class="full">
							<tr>
								<td class="contractor">
									<p><?php echo __('Contractor') ?>:</p>

									<?php if (isset($logo)): ?>
									<table class="in">
										<tr>
											<td>
												<img src="<?php echo $logo ?>" alt="logo">
											</td>
											<td>
									<?php endif ?>

									<!-- association info -->
									<b>
										<?php echo $invoice->assoc_name ?><br>
										<?php echo $invoice->assoc_street ?> <?php echo $invoice->assoc_street_number ?><br>
										<?php echo $invoice->assoc_town ?>, <?php echo $invoice->assoc_zip_code ?>
									</b>
									<br>
									<br>

									<?php echo __('Organization identifier') ?>:&nbsp;<?php echo $invoice->assoc_organization_identifier ?><br>
									<?php echo __('VAT organization identifier') ?>:&nbsp;<?php echo $invoice->assoc_vat_organization_identifier ?><br>
									<?php echo __('Phone') ?>:&nbsp;<?php echo $invoice->assoc_phone_number ?><br>
									<?php echo __('E-mail') ?>:&nbsp;<?php echo $invoice->assoc_email ?><br>

									<?php if (isset($logo)): ?>
											</td>
										</tr>
									</table>
									<?php endif ?>
								</td>
							</tr>
							<tr>
								<td class="bank">
									<table class="in">
										<tr>
											<td><?php echo __('Bank') ?>:</td>
											<td colspan="3"><?php echo $invoice->bank ?></td>
										</tr>
										<tr>
											<td><?php echo __('SWIFT') ?>:</td>
											<td colspan="3"><?php echo $invoice->swift ?></td>
										</tr>
										<tr>
											<td><?php echo __('IBAN') ?>:</td>
											<td colspan="3"><?php echo $invoice->iban ?></td>
										</tr>
										<tr>
											<td><?php echo __('Account number') ?>:</td>
											<td><?php echo $account_nr ?></td>
											<td><?php echo __('Bank code') ?>:</td>
											<td><?php echo $bank_code ?></td>
										</tr>
									</table>
								</td>
							</tr>
						</table>
					</td>
                                        
					<td class="nopad2">
						<table class="full">
							<tr>
								<td class="symbol">
									<table class="in">
									<tr>
										<td><?php echo __('Variable symbol') ?>:</td>
										<td class="right"><?php echo $invoice->var_sym ?></td>
									</tr>
									<?php if ($invoice->spec_sym): ?>
									<tr>
										<td><?php echo __('Specific symbol') ?>:</td>
										<td class="right"><?php echo $invoice->spec_sym ?></td>
									</tr>
									<?php endif ?>
									<?php if ($invoice->con_sym): ?>
									<tr>
										<td><?php echo __('Constant symbol') ?>:</td>
										<td class="right"><?php echo str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) ?></td>
									</tr>
									<?php endif ?>
									<tr>
										<td><?php echo __('Order nr.') ?>:</td>
										<td class="right"><?php echo $invoice->order_nr ?></td>
									</tr>
								</table>
								</td>
							</tr>
							<tr>
								<td class="customer">
									<p><?php echo __('Customer') ?>:</p>
									<b>
										<?php echo trim($invoice->partner_company) ?><br>
										<?php echo trim($invoice->partner_name) ?><br>
										<?= $invoice->partner_street?> <?php echo $invoice->partner_street_number ?><br>
										<?php echo $invoice->partner_town ?>, <?php echo $invoice->partner_zip_code ?>
									</b>
									<br>
									<br>
									<?php echo __('Organization identifier') ?>: <?php echo $invoice->partner_organization_identifier ?><br>
									<?php echo __('VAT organization identifier') ?>: <?php echo $invoice->partner_vat_organization_identifier ?>
								</td>
							</tr>
						</table>
					</td>
				</tr>
                        
				<tr>
					<td>
						<!-- payment type -->
						<table class="in">
							<!-- dates -->
							<tr>
								<td><?php echo __('Issue date') ?>:</td>
								<td class="date"><?php echo $date_inv ?></td>
							</tr>
							<tr>
								<td><?php echo __('Due date') ?>:</td>
								<td class="date"><?php echo $date_due ?></td>
							</tr>
							<tr>
								<td><?php echo __('Vat date') ?>:</td>
								<td class="date"><?php echo $date_vat ?></td>
							</tr>
							<tr>
								<td><?php echo __('Payment method') ?>:</td>
								<td class="paym"><?php echo $payment_method ?></td>
							</tr>
						</table>
					</td>
					<td>
						<p><?php echo __('End recipient') ?></p>
						<br>
						<br>
						<br>
					</td>
				</tr>
                    </table>
				<!-- items header -->

						<table class="items" autosize="1" style="border: 1px solid black;" >
							<tr style="border: 1px solid black;">
                                                                <td class="dname" style="width:20%; text-align:left; padding-bottom:5px; padding-left: 25px;"><?php echo __('Delivery name') ?></td>
                                                                <td class="quan" style="width:12%; padding-bottom:5px; padding-left: 17px;"><?php echo __('Quantity') ?></td>
                                                                <td class="unitp" style="width:10%; padding-bottom:5px; padding-left: 7px; "><?php echo __('Unit price') ?></td>
                                                                <td class="disc" style="width:7%; padding-bottom:5px"><?php echo __('Discount') ?></td>
                                                                <td class="price" style="padding-bottom:5px; padding-left: 55px;"><?php echo __('Price') ?></td>
                                                                <td class="vatp" style="padding-bottom:5px">%<?php echo __('VAT') ?></td>
                                                                <td class="vat" style="padding-bottom:5px; padding-left: 55px;" ><?php echo __('VAT') ?></td>
                                                                <td class="total" style="width:17%; padding-bottom:5px; padding-left: 25px;"><?php echo __($invoice->currency) ?> <?php echo __('Total') ?></td>
                                                        </tr>

							<!-- invoice text -->
							<tr>
								<td colspan="8" class="text">
									<?php echo $invoice->text ?>
								</td>
							</tr>

							<?php foreach ($invoice->invoice_items as $item): ?>
							<tr>
								<td class="left"><?php echo $item->name ?></td>
								<td><?php echo $item->quantity ?></td>
								<td><?php echo money::format($item->get_unit_price()) ?></td>
								<td><?php echo $invoice->discount * 100 ?>%</td>
								<td><?php echo money::format($item->get_price()) ?></td>
								<td><?php echo $item->vat_rate->vat_rate_perc ?>%</td>
								<td><?php echo money::format($item->get_vat()) ?></td>
								<td class="right"><?php echo money::format($item->get_price_vat()) ?></td>
							</tr>
							<?php endforeach ?>

							<!-- items total -->
							<tr>
								<td class="lastleft"><?php echo __('Items total') ?></td>
								<td class="last"></td>
								<td class="last"></td>
								<td class="last"></td>
								<td class="last"><?php echo money::format($invoice->get_total_price()) ?></td>
								<td colspan="2"  class="last"><?php echo money::format($invoice->get_total_vat()) ?></td>
								<td class="lastright"><?php echo money::format($invoice->get_total_price_vat()) ?></td>
							</tr>

							<!-- rounding -->
							<tr>
								<td colspan="7" class="left"><?php echo __('Rounding') ?></td>
								<td class="right"><?php echo money::format($rounding_amount) ?></td>
							</tr>

							<!-- amount to pay -->
							<tr>
								<td colspan="7" class="left"><b><?php echo __('Amount to pay') ?></b></td>
								<td class="right"><b><?php echo money::format($total_rounded_price_vat) ?></b></td>
							</tr>

						</table>
                    <table class="main">        

				<!-- issuer -->
				<tr>
					<td colspan="2" class="middle">
						<table class="in2">
							<tr>
								<td class="issuer"><?php echo __('Issued by') ?>:</td>
								<td>
									<?php echo $invoice->issuer->name ?> <?php echo $invoice->issuer->surname ?><br>
									<?php echo $issuer_email ?>
								</td>
								<td>
									<?php if (isset($stamp)): ?>
									<img src="<?php echo $stamp ?>" alt="stamp">
									<?php endif ?>
								</td>
							</tr>
						</table>
					</td>
				</tr>

				<?php if ($invoice->note != ""): ?>
				<tr>
					<td colspan="2">
						<table class="note">
							<tr>
								<td><?php echo $invoice->note ?></td>
							</tr>
						</table>
					</td>
				</tr>
				<?php endif ?>

				<!-- recapitulation -->
				<tr>
					<td colspan="2" class="nopad">
						<table class="footer">
							<tr>
								<td rowspan=5 class="qrcode">
									<?php if (isset($qrcode)): ?>
									<img src="<?php echo $qrcode ?>" alt="">
									<?php endif ?>
								</td>

								<td rowspan="4" class="header"><?php echo __('Tax recapitulation in') ?> <?php echo __($invoice->currency) ?>:</td>
								<td class="item header"><?php echo __('Tax base in') ?> <?php echo __($invoice->currency) ?></td>
								<td class="item header"><?php echo __('Rate') ?></td>
								<td class="item header"><?php echo __('Tax in') ?> <?php echo __($invoice->currency) ?></td>
								<td class="item header last"><?php echo __('Total with tax in') ?> <?php echo __($invoice->currency) ?></td>
							</tr>

							<?php foreach ($invoice->get_vat_prices() as $rate): ?>
							<tr>
								<td class="item"><?php echo money::format($rate['price']) ?></td>
								<td class="item"><?php echo $rate['vat_rate_perc'] ?>%</td>
								<td class="item"><?php echo money::format($rate['vat']) ?></td>
								<td class="item last"><?php echo money::format($rate['price_vat']) ?></td>
							</tr>
							<?php endforeach ?>

							<tr>
								<td colspan="5" >&nbsp;</td>
							</tr>

							<tr>
								<td class="qrcode">
									<?php if (isset($qrcode)) echo __('QR payment') ?>
								</td>
								<td colspan="2" class="signature"><?php echo __('Served to') ?>:</td>
								<td colspan="3" class="signature"><?php echo __('Stamp') ?>:</td>
							</tr>
						</table>
					</td>
				</tr>
                     </table>
			
		</div>

		<div>
			<?php echo __('Generated by') ?> <?php echo Settings::get('title') ?>
		</div>
	</body>
</html>
