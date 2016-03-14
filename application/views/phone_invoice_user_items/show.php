<h2><?php echo $headline ?></h2><br />

<?php if (count($links)): ?>
<?php echo implode(' | ', $links) ?><br />
<?php endif ?>

<table class="extended" style="float:left; margin-top:10px; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Type')?></th>
		<td><?php echo Phone_invoice_user_item_Model::get_type(
				$phone_invoice_user_item->type
		) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Description')?></th>
		<td><?php echo $phone_invoice_user_item->description ?></td>
	</tr>
	<?php if ($phone_invoice_user_item->number): ?>
	<tr>
		<th><?php echo __('Counterparty number')?></th>
		<td><?php echo $phone_invoice_user_item->number ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_invoice_user_item->length): ?>
	<tr>
		<th><?php echo __('Length')?></th>
		<td><?php echo $phone_invoice_user_item->length ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_invoice_user_item->transfered): ?>
	<tr>
		<th><?php echo __('Transfered')?></th>
		<td><?php echo $phone_invoice_user_item->transfered ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_invoice_user_item->apn): ?>
	<tr>
		<th><?php echo __('APN')?></th>
		<td><?php echo $phone_invoice_user_item->apn ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_invoice_user_item->period): ?>
	<tr>
		<th><?php echo __('Period')?></th>
		<td><?php echo $phone_invoice_user_item->period ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_invoice_user_item->roaming_zone): ?>
	<tr>
		<th><?php echo __('Roaming zone')?></th>
		<td><?php echo $phone_invoice_user_item->roaming_zone ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Date and time')?></th>
		<td><?php echo $phone_invoice_user_item->datetime ?></td>
	</tr>
	<tr>
		<th><?php echo __('Price out of tax')?></th>
		<td><?php echo money::format($phone_invoice_user_item->price)
				?> <?php echo $currency ?></td>
	</tr>
	<tr>
		<th><?php echo $phone_invoice_user_item->vat_rate ?></th>
		<td><?php echo money::format(
			$phone_invoice_user_item->price *
			$phone_invoice_user_item->vat_rate->vat_rate
		) ?> <?php echo $currency ?></td>
	</tr>
	<tr>
		<th><?php echo __('Price vat') ?></th>
		<td><b><?php echo money::format(
			$phone_invoice_user_item->price *
			(1 + $phone_invoice_user_item->vat_rate->vat_rate)
		) ?> <?php echo $currency ?></b></td>
	</tr>
</table>
