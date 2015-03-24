<h2><?php echo __('Detail of invoice') ?> <?php echo $phone_invoice->id; ?></h2><br />

<?php 
if (!$phone_invoice->locked):
	echo html::anchor('phone_invoices/add_credit_note/' . $phone_invoice->id, __('Add credit note to phone invoice')); ?>
<br /><br />
<?php endif; ?>

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $phone_invoice->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date of issue') ?></th>
		<td><?php echo date::pretty($phone_invoice->date_of_issuance) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billing period from') ?></th>
		<td><?php echo date::pretty($phone_invoice->billing_period_from) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billing period to') ?></th>
		<td><?php echo date::pretty($phone_invoice->billing_period_to) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Variable symbol') ?></th>
		<td><?php echo $phone_invoice->variable_symbol ?></td>
	</tr>
	<tr>
		<th><?php echo __('Specific symbol') ?></th>
		<td><?php echo $phone_invoice->specific_symbol ?></td>
	</tr>
	<tr>
		<th><?php echo __('Price out of tax') ?></th>
		<td><?php echo number_format($phone_invoice->total_price, 2, ',', ' ') ?> <?php echo __(Settings::get('currency')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Vat rate') ?></th>
		<td><?php echo $phone_invoice->vat_rate->vat_rate_perc . '%' ?></td>
	</tr>
	<tr>
		<th><?php echo __('Tax') ?></th>
		<td><?php echo number_format($phone_invoice->tax, 2, ',', ' ') ?> <?php echo __(Settings::get('currency')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price') ?></th>
		<td><b><?php echo number_format($phone_invoice->total_price + $phone_invoice->tax, 2, ',', ' ') ?> <?php echo __(Settings::get('currency')) ?></b></td>
	</tr>
	
	<?php if (!$phone_invoice->has_unassigned_numbers() &&
				$phone_invoice->has_company_group() &&
				!$phone_invoice->is_paid_company()): ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/states/locked.png')); ?></th>
		<th><?php echo ($unassigned_pays_count + $unassigned_thirdparty_pays_count? __('Assign pays before locking invoice') : html::anchor('phone_invoices/lock_set/' . $phone_invoice->id, $phone_invoice->locked ? __('Unlock invoice') : __('Lock invoice'))) ?></th>
	</tr>
	<?php endif; ?>
	
	<?php if ($phone_invoice->has_company_group()): ?>
	<?php if (!$phone_invoice->locked && 
				$this->acl_check_new('Phone_invoices_Controller', 'mail_warning') &&
				!$phone_invoice->is_paid_company()): ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/write_email.png')); ?></th>
		<th><?php echo html::anchor('phone_invoices/post_mail_warning/' . $phone_invoice->id, __('Send mail warning to users in company groups related with invoice')) ?></th>
	</tr>
	<?php endif; ?>
	<?php if (Settings::get('finance_enabled') && $phone_invoice->locked): ?>
	<?php if (!$phone_invoice->is_paid_company()): ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/grid_action/money.png')); ?></th>
		<th><?php echo html::anchor('phone_invoices/pay/' . $phone_invoice->id, __('Discount private services from phone keepers credit account')) ?></th>
	</tr>
	<?php else: ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/grid_action/money.png')); ?></th>
		<th style="color: green; font-weight: bold"><?php echo __('Discounted from credit accounts') ?></th>
	</tr>
	<?php endif; ?>
	<?php endif;?>
	<?php endif;?>
	
	<?php if (Settings::get('finance_enabled') && 
				Settings::get('vpn_invoicing_enabled') &&
				$phone_invoice->has_private_group()): ?>
	<?php if (!$phone_invoice->is_paid_private()): ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/grid_action/money.png')); ?></th>
		<th><?php echo html::anchor('phone_invoices/invoice/' . $phone_invoice->id, __('Invoice private phone groups')) ?></th>
	</tr>
	<?php else: ?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/grid_action/money.png')); ?></th>
		<th style="color: green; font-weight: bold"><?php echo __('Private phone groups invoiced') ?></th>
	</tr>
	<?php endif; ?>
	<?php endif; ?>
	
</table><br />

<?php if ($unassigned_pays_count + $unassigned_thirdparty_pays_count): ?>

<h2><?php echo __('Assign pays to phone numbers') ?></h2><br />

<?php if ($unassigned_pays_count): ?>
<?php echo $unassigned_pays_grid ?>
<br />
<?php endif; ?>
<?php if ($unassigned_thirdparty_pays_count): ?>
<?php echo $unassigned_thirdparty_pays_grid ?>
<br />
<?php endif;
endif; ?>


<h2><?php echo __('Phone groups in invoice') ?></h2><br />
<?php if ($unassigned):
		echo html::anchor('phone_invoices/show_unknown_group/' . $phone_invoice->id, __('Assign unknown phone numbers')) ?>
		<br><br>
<?php endif; ?>
<?php echo $grid ?>
