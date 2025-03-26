<h2><?php echo $headline ?></h2>

<?php if (count($links)): ?>
	<?php echo implode(' | ', $links) ?><br />
<?php endif ?>

<br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $invoice->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoice number') ?></th>
		<td><?php echo $invoice->invoice_nr ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoice type') ?></th>
		<td><?php echo callback::invoice_type_field($invoice, 'invoice_type') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Status') ?></th>
		<td><?php echo callback::invoice_status_field($invoice, 'status') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Not paid notifications') ?></th>
		<td><?php echo $invoice->notification_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Account assignment') ?></th>
		<td><?php if ($invoice->account_assignment_id): ?>
				<?php echo html::anchor('account_assignments/show/'.$invoice->account_assignment_id, $invoice->account_assignment->name) ?>
			<?php else: ?>
				<?php echo __('No accounting') ?>
			<?php endif ?>
		</td>
	</tr>
	<?php if ($invoice->order_id): ?>
	<tr>
		<th><?php echo __('Order2') ?></th>
		<td><?php echo html::anchor(url_lang::base().'orders/show/'.$invoice->order_id, $invoice->order->name) ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Date of issue') ?></th>
		<td><?php echo $invoice->date_inv ?></td>
	</tr>
	<tr>
		<th><?php echo __('Due date') ?></th>
		<td><?php echo $invoice->date_due ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date vat') ?></th>
		<td><?php echo $invoice->date_vat ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date pay') ?></th>
		<td><?php echo $invoice->date_pay ?></td>
	</tr>
	<tr>
		<th><?php echo __('Text') ?></th>
		<td><?php echo $invoice->text ?></td>
	</tr>
	<tr>
		<th colspan="2">
			<?php echo  __('Details') ?>
			<div style="float: right; text-align: right;">
				<?php echo html::anchor('',	html::image('media/images/icons/downarrow.png'),
															array('id' => 'invoice_details_button_link')
						) ?>
			</div>
		</th>
	</tr>
	<tr class="invoice_details">
		<th><?php echo __('Automatically generated') ?></th>
		<td><?php echo $invoice->automatically_generated ? __('Yes') : __('No') ?></td>
	</tr>
	<tr class="invoice_details">
		<th><?php echo __('Issued by') ?></th>
		<td><?php
					if ($this->acl_check_new('Users_Controller', 'users'))
						echo html::anchor('users/show/' . $invoice->issuer->id,
								$invoice->issuer->name . '&nbsp;' . $invoice->issuer->surname);
					else
						echo $invoice->issuer->name . '&nbsp;' . $invoice->issuer->surname;
		?></td>
	</tr>
	<tr class="invoice_details">
		<th><?php echo __('Vat') ?></th>
		<td><?php echo $invoice->vat ? __('Yes') : __('No') ?></td>
	</tr>
	<tr class="invoice_details">
		<th><?php echo __('Order number') ?></th>
		<td><?php echo !empty($invoice->order_nr) ? $invoice->order_nr : '' ?></td>
	</tr>
	<tr class="invoice_details">
		<th><?php echo __('Discount') ?></th>
		<td><?php echo callback::percent2($invoice, 'discount') ?></td>
	</tr>
	<tr>
		<th colspan="2">
			<?php echo  __('Payment information') ?>
			<div style="float: right; text-align: right;">
				<?php echo html::anchor('',	html::image('media/images/icons/downarrow.png'),
															array('id' => 'invoice_payment_info_button_link')
						) ?>
			</div>
		</th>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Currency') ?></th>
		<td><?php echo __($invoice->currency) ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Payment method') ?></th>
		<td><?php echo callback::invoice_payment_method_field($invoice, 'payment_method') ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Rounding') ?></th>
		<td><?php echo Invoice_Model::get_rounding_type($invoice->rounding_type) ?></td>
	</tr>
	<?php if($invoice->payment_method == Invoice_Model::PM_TRANSFER ||
				$invoice->payment_method == Invoice_Model::PM_POSTAL_ORDER) { ?>
	<tr class="invoice_payment_info">
		<th><?php echo __('Bank account name') ?></th>
		<td><?php echo $invoice->bank ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('SWIFT') ?></th>
		<td><?php echo $invoice->swift ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('IBAN') ?></th>
		<td><?php echo $invoice->iban ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Account number') ?></th>
		<td><?php echo $invoice->account_nr ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Variable symbol') ?></th>
		<td><?php echo !empty($invoice->var_sym) ? $invoice->var_sym : '' ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Specific symbol') ?></th>
		<td><?php echo !empty($invoice->spec_sym) ? $invoice->spec_sym : '' ?></td>
	</tr>
	<tr class="invoice_payment_info">
		<th><?php echo __('Constant symbol') ?></th>
		<td><?php echo !empty($invoice->con_sym) ? str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) : '' ?></td>
	</tr>
	<?php } ?>
	<tr>
		<th colspan="2"><?php echo  __('Note') ?></th>
	</tr>
	<tr>
		<td colspan="2"><?php echo str_replace("\n", "<br>", $invoice->note) ?></th>
	</tr>
	<tr>
		<th colspan="2">
			<?php echo  __('Internal note') ?> <?= help::hint('internal_note') ?>
			<div style="float: right; text-align: right;">
				<?php echo html::anchor('/invoices/comment/'.$invoice->id, __("Edit note"),
															array('id' => 'invoice_comment', 'class' => 'popup_link')
						) ?>
			</div>
		</th>
	</tr>
	<tr>
		<td colspan="2"><?php echo str_replace("\n", "<br/>", $invoice->note_internal) ?></th>
	</tr>
</table>

<table class="extended" cellspacing="0" style="float:left; margin-left:10px; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Contact information') ?></th>
	</tr>
<?php
	if (!empty($partner) && $this->acl_check_new('Members_Controller', 'members'))
	{ ?>
	<tr>
		<th><?php echo __('Member') ?></th>
		<td><?php echo html::anchor('members/show/'.$partner->id, $partner->name) ?></td>
	</tr>
<?php
	}
?>
	<?php
	if (!empty($invoice->partner_company))
	{ ?>
	<tr>
		<th><?php echo __('Company') ?></th>
		<td><?php echo ($invoice->partner_company) ?></td>
	</tr>
<?php
	}
?>
<?php
	if (!empty($invoice->partner_name))
	{ ?>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo ($invoice->partner_name) ?></td>
	</tr>
<?php
	}
?>
	<tr>
		<th><?php echo __('Street') ?></th>
		<td><?php echo ($invoice->partner_street) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street number') ?></th>
		<td><?php echo ($invoice->partner_street_number) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo ($invoice->partner_town) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Zip code') ?></th>
		<td><?php echo ($invoice->partner_zip_code) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Country') ?></th>
		<td><?php echo callback::country_field($invoice, 'partner_country_id') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Organization identifier') ?></th>
		<td><?php echo ($invoice->partner_organization_identifier) ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT organization identifier') ?></th>
		<td><?php echo ($invoice->partner_vat_organization_identifier) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Phone') ?></th>
		<td><?php echo ($invoice->partner_phone_number) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Email') ?></th>
		<td><?php echo ($invoice->partner_email) ?></td>
	</tr>
</table><br />

<div class="clear"></div>

<table class="extended" cellspacing="0" style="float:left; margin-top:10px; width:730px;">
	<tr>
		<th colspan="4"><?php echo  __('Summary') ?></th>
	</tr>
	<tr>
		<th><?php echo __('VAT rate') ?></th>
		<th><?php echo __('Price') ?></th>
		<th><?php echo __('VAT') ?></th>
		<th><?php echo __('Price VAT') ?></th>
	</tr>
<?php foreach ($prices as $type => $vat_rate): ?>
<?php if (!empty($vat_rate['price_vat'])): ?>
	<tr>
		<th><?php echo Vat_rate_Model::get_vat_rate_type($type) .
						' - ' . $vat_rate['vat_rate_perc'] . '&nbsp;%' ?></th>
		<td><?php echo money::format($vat_rate['price']) .
						'&nbsp;' . __($invoice->currency) ?></td>
		<td><?php echo money::format($vat_rate['vat']) .
						'&nbsp;' . __($invoice->currency) ?></td>
		<td><?php echo money::format($vat_rate['price_vat']) .
						'&nbsp;' . __($invoice->currency) ?></td>
	</tr>
<?php endif ?>
<?php endforeach ?>
	<tr>
		<th><?php echo __('Total') ?></th>
		<td><b><?php echo money::format($total_price) .
						'&nbsp;' . __($invoice->currency) ?></b></td>
		<td><b><?php echo money::format($total_vat) .
						'&nbsp;' . __($invoice->currency) ?></b></td>
		<td><b><?php echo money::format($total_price_vat) .
						'&nbsp;' . __($invoice->currency) ?></b></td>
	</tr>
	<tr>
		<th colspan="3"><?php echo __('Rounding') ?></th>
		<td><?php echo money::format($rounding_amount) .
						'&nbsp;' . __($invoice->currency) ?></td>
	</tr>
	<tr>
		<th colspan="3"><?php echo __('Total payment') ?></th>
		<td><b><?php echo money::format($rounded_price) . '&nbsp;' .
						__($invoice->currency) ?></b></td>
	</tr>
	<?php if ($invoice->debt): ?>
	<tr>
		<th colspan="3"><?php echo __('Debt') ?></th>
		<td><b class="red"><?php echo money::format($invoice->debt) . '&nbsp;' .
						__($invoice->currency) ?></b></td>
	</tr>
	<?php endif ?>
</table>

<div class="clear"></div>

<br />
<h3><?php echo __('Invoice items') ?></h3>

<?php	if ($this->acl_check_new('Invoices_Controller', 'invoices'))
		{
			echo html::anchor('invoice_items/add/' . $invoice->id, __('Add new items'), array('title' => __('Add new items'), 'class' => 'popup_link'));
			echo '<br />';
		}
?>
<?php echo form::close() ?>
<br />
<?php echo $grid ?>

<div class="clear"></div>
<br /><br />
<h3><?= __('Invoice notifications') ?></h3><br />

<?= $notifications_grid ?>
