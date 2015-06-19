<h2><?php echo $headline ?></h2><br />
<?php	if ($this->acl_check_edit('Vouchers_Controller', 'vouchers'))
		{
			echo html::anchor('voucher_items/edit/' . $voucher_item->id, __('Edit'));
			echo '<br />';
		}
?>
<br />

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $voucher_item->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Voucher number') ?></th>
		<td><?php echo $voucher_item->voucher->voucher_nr ?></td>
	</tr>
	<tr>
		<th><?php echo __('Account assignment') ?></th>
		<td><?php if (empty($voucher_item->account->id))
						echo __('Default');
					else
						echo $voucher_item->account->account_attribute_id .
								' - ' . $voucher_item->account->name;
			?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $voucher_item->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Code') ?></th>
		<td><?php echo $voucher_item->code ?></td>
	</tr>
		<tr>
		<th><?php echo __('VAT rate') ?></th>
		<td><?php echo $voucher_item->vat_rate->name . '&nbsp;-&nbsp;' .
						$voucher_item->vat_rate->vat_rate_perc . '&nbsp;%' ?></td>
	</tr>
<?php
	$total_price = money::get_price($voucher_item->price * $voucher_item->quantity, 
									$voucher_item->vat_included, 
									$voucher_item->vat_rate->vat_rate);
	$total_price_vat = money::get_price_with_vat($voucher_item->price * $voucher_item->quantity, 
										$voucher_item->vat_included, 
										$voucher_item->vat_rate->vat_rate);
?>
	<tr>
		<th><?php echo __('Price') ?></th>
		<td><?php echo money::format($voucher_item->price) .
						'&nbsp;' . __($voucher_item->voucher->currency) ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT included') ?></th>
		<td><?php echo callback::boolean($voucher_item, 'vat_included') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Quantity') ?></th>
		<td><?php echo $voucher_item->quantity ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price') ?></th>
		<td><?php echo money::format($total_price) .
						'&nbsp;' . __($voucher_item->voucher->currency) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price with vat') ?></th>
		<td><?php echo money::format($total_price_vat) .
						'&nbsp;' . __($voucher_item->voucher->currency) ?></td>
	</tr>
</table>