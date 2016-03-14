<!doctype html>
<html>
<head>
	<title><?php echo __('Invoice') ?></title>
	<STYLE type="text/css">
		body { padding: 0px; }
		p { font-size: 10px; padding: 0; margin: 0}
		table { font-size:12px; width:100%; border-collapse:collapse; border: 1px solid black; }
		.summary {padding: 5px; font-weight: bold; background: #ff5555; color: white;}
		.summary td {padding: 5px;}
		.summary.overview td { width: 2cm;}
		.big { font-size: 17px; }
		table { padding-bottom: 10px;}
		.tbody tr:nth-child(even) { background: #dddddd; }
		tr { width: 100%;}
		td { text-align: left; padding-left: 5px;}
		td.service { font-size: 15px; margin-left: 5px; }
		.tbody td.date { width: 3.5cm; }
		.tbody td.number { width: 2.5cm; }
		.tbody td.length { width: 1.5cm; }
		.tbody td.price { width: 2cm; }
		.space { height: 20px; }
		.smallspace { height: 10px; }
	</STYLE>
</head>
<body>
<div style="width: <?php echo $page_width ?>; min-height: <?php echo $page_height ?>">
	<table class="summary">
		<tr>
			<td><?php echo __('Phone group')?></td>
			<td class="big"><?php echo $group->name;?></td>
		</tr>
		<tr>
			<td><?php echo __('Type')?></td>
			<td><?php callback::phone_group_type_field($group, 'type')?></td>
		</tr>
		<tr>
			<td><?php echo __('Billing period from')?></td>
			<td><?php echo date::pretty($invoice->billing_period_from)?></td>
		</tr>
		<tr>
			<td><?php echo __('Billing period to')?></td>
			<td><?php echo date::pretty($invoice->billing_period_to)?></td>
		</tr>
		<tr>
			<td><?php echo __('VAT')?></td>
			<td><?php echo $invoice->vat_rate->vat_rate_perc."%"?></td>
		</tr>
	</table>
	<div class="space"></div>
	<table class="summary">
		<tr>
			<td class="big"><?php echo $d['data']['phone_number']; ?></td>
			<td></td>
		</tr>
		<tr>
			<td><?php echo __('Items not subject to VAT').' '.$d['data']['services_no_tax_price'].' '.Settings::get('currency')?></td>
			<td><?php echo __('Total price').': '.($d['data']['services_price']+$d['data']['services_no_tax_price']+$d['data']['fees_price']).' '.Settings::get('currency')?></td>
		</tr>
		<tr>
			<td><?php echo __('Items subject to VAT').': '.($d['data']['services_price']+$d['data']['fees_price']).' '.Settings::get('currency')?></td>
			<td><?php echo __('Total price with VAT').': '.($d['data']['services_price']+$d['data']['services_tax']+$d['data']['services_no_tax_price']+$d['data']['fees_price']+$d['data']['fees_tax']).' '.Settings::get('currency')?></td>
		</tr>
	</table>
	<table class="summary overview">
		<tr>
			<td><?php echo __('Calls')?></td>
			<td><?php echo __('Fixed calls')?></td>
			<td><?php echo __('VPN calls')?></td>
			<td><?php echo __('Connections')?></td>
			<td><?php echo __('SMS messages')?></td>
			<td><?php echo __('Roaming SMS messages')?></td>
			<td><?php echo __('Pays')?></td>
			<td><?php echo __('Third party pays')?></td>
		</tr>
		<?php if ($group->type == Phone_group_Model::TYPE_COMPANY): ?>
		<tr>
			<td><?php echo number_format($prices->phone_calls_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_fixed_calls_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_vpn_calls_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_connections_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_sms_messages_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_roaming_sms_messages_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_pays_company, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_thirdparty_pays_company, 2, ',', ' ') ?></td>
		</tr>
		<?php else: ?>
		<tr>
			<td><?php echo number_format($prices->phone_calls_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_fixed_calls_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_vpn_calls_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_connections_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_sms_messages_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_roaming_sms_messages_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_pays_private, 2, ',', ' ') ?></td>
			<td><?php echo number_format($prices->phone_thirdparty_pays_private, 2, ',', ' ') ?></td>
		</tr>
		<?php endif; ?>
	</table>
	<?php if (!empty($d['calls'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Calls')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"><?php echo __('Length')?></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['calls'] AS $s): ?>
		<tr>
			<td><?php echo $s['description']; ?></td>
			<td><?php echo $s['datetime']; ?></td>
			<td><?php echo $s['number']; ?></td>
			<td><?php echo $s['length']; ?></td>
			<td><?php echo $s['price']; ?></td>
		</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>
	<?php if (!empty($d['fixed_calls'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Fixed calls')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"><?php echo __('Length')?></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['fixed_calls'] AS $s): ?>
			<tr>
				<td></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td><?php echo $s['length']; ?></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['vpn_calls'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('VPN calls')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"><?php echo __('Length')?></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['vpn_calls'] AS $s): ?>
			<tr>
				<td></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td><?php echo $s['length']; ?></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['connections'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Connections')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Transfered')?></td><td class="length"></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['connections'] AS $s): ?>
			<tr>
				<td></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['transfered']; ?></td>
				<td></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['sms_messages'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('SMS')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['sms_messages'] AS $s): ?>
			<tr>
				<td><?php echo $s['description']; ?></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['roaming_sms_messages'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Roaming SMS')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['roaming_sms_messages'] AS $s): ?>
			<tr>
				<td><?php echo $s['roaming_zone']; ?></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['pays'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Pays')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"></td><td class="price"><?php echo __('Price out of tax')?></td>
		</tr>
		<?php foreach ($d['pays'] AS $s): ?>
			<tr>
				<td><?php echo $s['description']; ?></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>

	<?php if (!empty($d['thirdparty_pays'])): ?>
	<table class="tbody">
		<tr class="thead">
			<td class="service"><?php echo __('Third party pays')?></td><td class="date"><?php echo __('Date and time')?></td><td class="number"><?php echo __('Phone number')?></td><td class="length"></td><td class="price"><?php echo __('Price')?></td>
		</tr>
		<?php foreach ($d['thirdparty_pays'] AS $s): ?>
			<tr>
				<td><?php echo $s['description']; ?></td>
				<td><?php echo $s['datetime']; ?></td>
				<td><?php echo $s['number']; ?></td>
				<td></td>
				<td><?php echo $s['price']; ?></td>
			</tr>
		<?php endforeach; ?>
	</table><div class="smallspace"></div>
	<?php endif; ?>
</div>
<div>
	<?php echo __('Generated by') ?> <?php echo Settings::get('title') ?>
</div>
</body>
</html>