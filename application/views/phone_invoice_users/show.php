<h2><?php echo $headline ?></h2><br />

<?php if (count($links)): ?>
<?php echo implode(' | ', $links) ?><br /><br />
<?php endif ?>

<?php if (count($private_total_prices)): ?>

<h3><?php echo __('Private items') ?></h3>
<br>
<table class="extended">
<tr>
	<th><?php echo __('VAT rate') ?></th>
	<th><?php echo __('Price') ?></th>
	<th><?php echo __('VAT') ?></th>
	<th><?php echo __('Price VAT') ?></th>
</tr>
<?php foreach ($private_total_prices as $price): ?>
<tr>
	<th><?php echo Vat_rate_Model::get_vat_rate_type($price->vat_rate_type) ?> - <?php echo $price->vat_rate_perc ?>%</th>
	<td><?php echo money::format($price->price) ?> <?php echo $currency ?></td>
	<td><?php echo money::format($price->vat) ?> <?php echo $currency ?></td>
	<td><?php echo money::format($price->price_vat) ?> <?php echo $currency ?></td>
</tr>
<?php endforeach ?>
<tr>
	<th><?php echo __('Total') ?></th>
	<td><b><?php echo money::format($private_total_sum['price']).'&nbsp;' . $currency ?></b></td>
	<td><b><?php echo money::format($private_total_sum['vat']) . '&nbsp;' . $currency ?></b></td>
	<td><b><?php echo money::format($private_total_sum['price_vat']) .'&nbsp;' . $currency ?></b></td>
</tr>
</table>

<?php foreach ($private_sums as $sum): ?>
<?php endforeach ?>

<?php endif ?>

<?php if (count($company_total_prices)): ?>

<h3><?php echo __('Company items') ?></h3>
<br>
<table class="extended">
<tr>
	<th><?php echo __('VAT rate') ?></th>
	<th><?php echo __('Price') ?></th>
	<th><?php echo __('VAT') ?></th>
	<th><?php echo __('Price VAT') ?></th>
</tr>
<?php foreach ($company_total_prices as $price): ?>
<tr>
	<th><?php echo Vat_rate_Model::get_vat_rate_type($price->vat_rate_type) ?> - <?php echo $price->vat_rate_perc ?>%</th>
	<td><?php echo money::format($price->price) ?> <?php echo $currency ?></td>
	<td><?php echo money::format($price->vat) ?> <?php echo $currency ?></td>
	<td><?php echo money::format($price->price_vat) ?> <?php echo $currency ?></td>
</tr>
<?php endforeach ?>
<tr>
	<th><?php echo __('Total') ?></th>
	<td><b><?php echo money::format($company_total_sum['price']).'&nbsp;' . $currency ?></b></td>
	<td><b><?php echo money::format($company_total_sum['vat']) . '&nbsp;' . $currency ?></b></td>
	<td><b><?php echo money::format($company_total_sum['price_vat']) .'&nbsp;' . $currency ?></b></td>
</tr>
</table>
<?php endif ?>

<br>
<?php echo $table ?>
