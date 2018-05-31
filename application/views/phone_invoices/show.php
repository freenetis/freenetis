<h2><?php echo $headline ?></h2><br />

<?php if (count($links)): ?>
<?php echo implode(' | ', $links) ?><br />
<?php endif ?>

<table class="extended" style="float:left; margin-top:10px; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID')?></th>
		<td><?php echo $phone_invoice->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date of issue')?></th>
		<td><?php echo $phone_invoice->date_of_issuance ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billing period from')?></th>
		<td><?php echo $phone_invoice->billing_period_from ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billing period to')?></th>
		<td><?php echo $phone_invoice->billing_period_to ?></td>
	</tr>
	<tr>
		<th><?php echo __('Variable symbol')?></th>
		<td><?php echo $phone_invoice->variable_symbol ?></td>
	</tr>
	<tr>
		<th><?php echo __('Specific symbol')?></th>
		<td><?php echo $phone_invoice->specific_symbol ?></td>
	</tr>
</table>

<div class="clear"></div>

<table class="extended" cellspacing="0" style="float:left; margin-top:10px; width:730px;">
	<tr>
		<th></th>
		<th><?php echo __('Price out of tax') ?></th>
		<th><?php echo __('Tax') ?></th>
		<th><?php echo __('Price vat') ?></th>
	</tr>
<?php foreach ($vat_rate_prices as $prices): ?>
	<tr>
		<th><?php echo $prices->name ?> (<?php echo $prices->vat_rate_perc ?>%)</th>
		<td><?php echo money::format($prices->price) ?> <?php echo Settings::get('currency') ?></td>
		<td><?php echo money::format($prices->vat) ?> <?php echo Settings::get('currency') ?></td>
		<td><?php echo money::format($prices->price_vat) ?> <?php echo Settings::get('currency') ?></td>
	</tr>
<?php endforeach ?>
	<tr>
		<th>
			<b><?php echo __('Total') ?></b>
		</th>
		<td>
			<b><?php echo money::format($total_prices->price) ?> <?php echo Settings::get('currency') ?></b>
		</td>
		<td>
			<b><?php echo money::format($total_prices->vat) ?> <?php echo Settings::get('currency') ?></b>
		</td>
		<td>
			<b><?php echo money::format($total_prices->price_vat) ?> <?php echo Settings::get('currency') ?></b>
		</td>
	</tr>
</table>
<div class="clear"></div>

<?php if($phone_groups_grid != ''): ?>
<br />
<h3><?php echo __('Phone groups in invoice') ?></h3>
<?php echo $phone_groups_grid ?>
<?php endif ?>