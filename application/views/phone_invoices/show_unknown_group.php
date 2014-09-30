<h2><?php echo __('Unassigned phone numbers in invoice') ?></h2><br />

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('Billing period from') ?></th>
		<td><?php echo date::pretty($phone_invoice->billing_period_from) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billing period to') ?></th>
		<td><?php echo date::pretty($phone_invoice->billing_period_to) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Price out of tax') ?></th>
		<td><?php echo number_format($total_price, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Tax') ?></th>
		<td><?php echo number_format($total_price_vat - $total_price, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price') ?></th>
		<td><b><?php echo number_format($total_price_vat, 2, ',', ' ') . '&nbsp;' . __(Settings::get('currency')) ?></b></td>
	</tr>
</table><br />

<h2><?php echo __('Phone numbers') ?></h2><br />
<?php echo $grid ?>
