<h2><?php echo $headline ?></h2>
<?php echo html::anchor('vat_rates/edit/' . $vat_rate->id, __('Edit')) ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $vat_rate->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $vat_rate->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Valid from') ?></th>
		<td><?php echo $vat_rate->valid_from ?></td>
	</tr>
	<tr>
		<th><?php echo __('Valid to') ?></th>
		<td><?php echo $vat_rate->valid_to ?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo callback::vat_rate_type_field($vat_rate, 'type') ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT rate') ?></th>
		<td><?php echo callback::percent($vat_rate, 'vat_rate_perc') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Active') ?></th>
		<td><?php echo (strtotime($vat_rate->valid_from) < time() && 
						strtotime($vat_rate->valid_to) > time()) ? __('Yes') : __('No') ?></td>
	</tr>
</table>
<div class="clear"></div>
