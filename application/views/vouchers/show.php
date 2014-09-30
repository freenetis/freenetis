<h2><?php echo $headline ?></h2>
<?php echo $links ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $voucher->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Voucher number') ?></th>
		<td><?php echo $voucher->voucher_nr ?></td>
	</tr>
	<tr>
		<th><?php echo __('Voucher type') ?></th>
		<td><?php echo callback::voucher_type_field($voucher, 'voucher_type') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Account assignment') ?></th>
		<td><?php echo (!empty($account) ? $account->account_attribute_id . '&nbsp;-&nbsp;' . $account->name : 
											__('No accounting')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Cash') ?></th>
		<td><?php echo (!empty($cash) ? $cash->account_attribute_id . '&nbsp;-&nbsp;' . $cash->name : 
											__('Noneii')) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Automatically generated') ?></th>
		<td><?php echo $voucher->automatically_generated ? __('Yes') : __('No') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Issued by') ?></th>
		<td><?php echo html::anchor('users/show/' . $issuer->id, 
						$issuer->name . '&nbsp;' . $issuer->surname) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date of issue') ?></th>
		<td><?php echo $voucher->date_issued ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date paid') ?></th>
		<td><?php echo $voucher->date_paid ?></td>
	</tr>
	<tr>
		<th><?php echo __('Currency') ?></th>
		<td><?php echo __($voucher->currency) ?></td>
	</tr>
	<tr>
		<th colspan="2"><?php echo  __('Text') ?></th>
	</tr>
	<tr>
		<td colspan="2"><?php echo $voucher->text ?></th>
	</tr>
	<tr>
		<th colspan="2"><?php echo  __('Note') ?></th>
	</tr>
	<tr>
		<td colspan="2"><?php echo $voucher->note ?></th>
	</tr>
</table>

<table class="extended" cellspacing="0" style="float:left; margin-left:10px; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Contact information') ?></th>
	</tr>
<?php 
	if (!empty($partner))
	{ ?>
	<tr>
		<th><?php echo __('Member') ?></th>
		<td><?php echo html::anchor('members/show/'.$partner->id, $partner->name) ?></td>
	</tr>
<?php
	}
?>
	<?php 
	if (!empty($voucher->partner_company))
	{ ?>
	<tr>
		<th><?php echo __('Company') ?></th>
		<td><?php echo ($voucher->partner_company) ?></td>
	</tr>
<?php
	}
?>
<?php 
	if (!empty($voucher->partner_name))
	{ ?>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo ($voucher->partner_name) ?></td>
	</tr>
<?php
	}
?>	
	<tr>
		<th><?php echo __('Street') ?></th>
		<td><?php echo ($voucher->partner_street) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street number') ?></th>
		<td><?php echo ($voucher->partner_street_number) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo ($voucher->partner_town) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Zip code') ?></th>
		<td><?php echo ($voucher->partner_zip_code) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Country') ?></th>
		<td><?php echo callback::country_field($voucher, 'partner_country_id') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Organization identifier') ?></th>
		<td><?php echo ($voucher->partner_organization_identifier) ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT organization identifier') ?></th>
		<td><?php echo ($voucher->partner_vat_organization_identifier) ?></td>
	</tr>
</table><br />

<div class="clear"></div>

<?php  
	$prices = Vouchers_Controller::get_prices($voucher->id);

	$price_rounded = ceil($prices['total']['price_vat']);
?>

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
<?php foreach ($prices['vat_rates'] as $type => $vat_rate) { 
			if (!empty($vat_rate['price_vat'])) { ?>
				<tr>
					<th><?php echo Vat_rate_Model::get_vat_rate_type($type) .
									' - ' . $vat_rate['vat_rate_perc'] . '&nbsp;%' ?></th>
					<td><?php echo money::format($vat_rate['price'])
									. '&nbsp;' . __($voucher->currency) ?></td>	
					<td><?php echo money::format($vat_rate['vat']) .
									'&nbsp;' . __($voucher->currency) ?></td>	
					<td><?php echo money::format($vat_rate['price_vat']) .
									'&nbsp;' . __($voucher->currency) ?></td>	
				</tr>
<?php		}
		} ?>
	<tr>
		<th><?php echo __('Total') ?></th>
		<td><?php echo money::format($prices['total']['price']) .
						'&nbsp;' . __($voucher->currency) ?></td>
		<td><?php echo money::format($prices['total']['vat']) .
						'&nbsp;' . __($voucher->currency) ?></td>
		<td><?php echo money::format($prices['total']['price_vat']) .
						'&nbsp;' . __($voucher->currency) ?></td>
	</tr>
	<tr>
		<th colspan="3"><?php echo __('Rounding') ?></th>
		<td><?php echo money::format(round($price_rounded - $prices['total']['price_vat'], 2)) . 
						'&nbsp;' . __($voucher->currency) ?></td>
	</tr>
	<tr>
		<th colspan="3"><?php echo __('Total payment') ?></th>
		<td><?php echo money::format($price_rounded) . '&nbsp;' .
						__($voucher->currency) ?></td>
	</tr>
</table>

<div class="clear"></div>
	
<br />
<h3><?php echo __('Voucher items') ?></h3>
<?php	if ($this->acl_check_new('Vouchers_Controller', 'vouchers'))
		{
			echo html::anchor('voucher_items/add/' . $voucher->id, __('Add new items'), 
					array('title' => __('Add new items'), 'class' => 'popup_link'));
			echo '<br />';
		}
?>
<?php echo form::close() ?>
<br />
<?php echo $grid ?>