<h2><?php echo __('Detail of invoice for phone group') . ' ' . $phone_group->name ?></h2><br />
<?php
if ($this->acl_check_view('Phone_groups_Controller', 'phone_groups', $phone_group->member_id) &&
	$this->acl_check_view('Phone_invoices_Controller', 'user_invoices', $phone_group->member_id))
{
	echo html::anchor('phone_invoices/export/'.$phone_invoice->id . '/'.$phone_group->id, __('Export'));
}
?><br /><br />
<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('Phone group') ?></th>
		<td><?php echo html::anchor('phone_groups/show/' . $phone_group->id,
										$phone_group->name) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo callback::phone_group_type_field($phone_group, 'type') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Member') ?></th>
		<td><?php echo html::anchor('members/show/' . $phone_group->member->id, 
										$phone_group->member->name) ?></td>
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
		<th><?php echo __('Vat rate') ?></th>
		<td><?php echo $phone_invoice->vat_rate->vat_rate_perc . '%' ?></td>
	</tr>
	<?php if (Settings::get('finance_enabled') && 
				Settings::get('vpn_invoicing_enabled') &&
				!empty($invoice_id)):
	?>
	<tr>
		<th><?php echo html::image(array('src' => 'media/images/icons/grid_action/money.png')); ?></th>
		<th><?php echo html::anchor('invoices/show/' . $invoice_id, __('Invoice')) ?></th>
	</tr>
	<?php endif; ?>
</table><br />

<table class="extended" cellspacing="0" style="width:600px;">
	<tr>
		<th colspan="4"><?php echo  __('Private items') ?></th>
	</tr>
	<tr>
		<th></th>
		<th><?php echo __('Price') ?></th>
		<th><?php echo __('VAT') ?></th>
		<th><?php echo __('Price VAT') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Services') ?></th>
		<td><?php echo number_format($services, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
		<td><?php echo number_format($services_vat - $services, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
		<td><?php echo number_format($services_vat, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
	</tr>
	<tr>
		<th><?php echo __('Fees') ?></th>
		<td><?php echo number_format($fees, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
		<td><?php echo number_format($fees_vat - $fees, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
		<td><?php echo number_format($fees_vat, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>	
	</tr>
	<tr>
		<th><?php echo __('Total') ?></th>
		<td><b><?php echo number_format($services + $fees, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></b></td>	
		<td><b><?php echo number_format($services_vat + $fees_vat - $services - $fees, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></b></td>	
		<td><b><?php echo number_format($services_vat + $fees_vat, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></b></td>	
	</tr>
</table>
<br/><br/>

<h2><?php echo __('Phones in invoice') ?></h2><br />
<?php echo $grid ?>
