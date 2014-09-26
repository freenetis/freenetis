<h2><?php echo $headline ?></h2><br />
<?php	if ($this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			echo html::anchor('invoice_items/edit/' . $invoice_item->id, __('Edit'));
			echo '<br />';
		}
?>
<br />

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $invoice_item->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoice number') ?></th>
		<td><?php echo $invoice_item->invoice->invoice_nr ?></td>
	</tr>
	<tr>
		<th><?php echo __('Account assignment') ?></th>
		<td><?php if (empty($invoice_item->account->id))
						echo __('Default');
					else
						echo $invoice_item->account->account_attribute_id .
								' - ' . $invoice_item->account->name;
			?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $invoice_item->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Code') ?></th>
		<td><?php echo $invoice_item->code ?></td>
	</tr>
	<tr>
		<th><?php echo __('Author fee') ?></th>
		<td><?php echo $invoice_item->author_fee ?></td>
	</tr>
	<tr>
		<th><?php echo __('Contractual increase') ?></th>
		<td><?php echo $invoice_item->contractual_increase ?></td>
	</tr>
	<tr>
		<th><?php echo __('Service') ?></th>
		<td><?php echo callback::boolean($invoice_item, 'service') ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT rate') ?></th>
		<td><?php echo $invoice_item->vat_rate->name . '&nbsp;-&nbsp;' .
						$invoice_item->vat_rate->vat_rate_perc . '&nbsp;%' ?></td>
	</tr>
<?php
	$total_price = money::get_price($invoice_item->price * $invoice_item->quantity, 
								$invoice_item->vat_included, 
								$invoice_item->vat_rate->vat_rate);
	$total_price_vat = money::get_price_with_vat($invoice_item->price * $invoice_item->quantity, 
											$invoice_item->vat_included, 
											$invoice_item->vat_rate->vat_rate);
?>
	<tr>
		<th><?php echo __('Price') ?></th>
		<td><?php echo money::format($invoice_item->price) . '&nbsp;' . 
						__($invoice_item->invoice->currency) ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT included') ?></th>
		<td><?php echo callback::boolean($invoice_item, 'vat_included') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Quantity') ?></th>
		<td><?php echo $invoice_item->quantity ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price') ?></th>
		<td><?php echo money::format($total_price) . '&nbsp;' . 
						__($invoice_item->invoice->currency) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Total price with vat') ?></th>
		<td><?php echo money::format($total_price_vat) . '&nbsp;' . 
						__($invoice_item->invoice->currency) ?></td>
	</tr>
</table>