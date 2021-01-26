<h2><?php echo $headline ?></h2>

<?php
$links = array();

$links[] = html::anchor('members_fees/edit/' . $members_fee->id, __('Edit'));
		
$links[] = html::anchor('members_fees/delete/' . $members_fee->id, __('Delete'), array('class' => 'delete_link'));
		
echo implode(' | ', $links);
?>
<br /><br />

<?php if(!$is_service) : ?>
	<table class="extended" cellspacing="0" style="float:left; width:360px;">
		<tr>
			<th colspan="2"><?php echo  __('Basic information') ?></th>
		</tr>
		<tr>
			<th><?php echo __('ID') ?></th>
			<td><?php echo $members_fee->id ?></td>
		</tr>
		<tr>
			<th><?php echo __('Fee') ?></th>
			<td><?php echo html::anchor(
				'fees/show/'.$members_fee->fee_id,
				$members_fee->fee
			) ?></td>
		</tr>
		<tr>
			<th><?php echo __('Amount') ?></th>
			<td><?php echo $members_fee->amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal invoice amount') ?></th>
			<td><?php echo $members_fee->minimal_invoice_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal fulfilment amount') ?></th>
			<td><?php echo $members_fee->minimal_fulfilment_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Activation date') ?></th>
			<td><?php echo $members_fee->activation_date ?></td>
		</tr>
		<tr>
			<th><?php echo __('Deactivation date') ?></th>
			<td><?php echo $members_fee->deactivation_date ?></td>
		</tr>
		<?php if ($members_fee->speed_class_id): ?>
		<tr>
			<th><?php echo __('Speed class') ?></th>
			<td><?php echo html::anchor(
				'speed_classes/show/'.$members_fee->speed_class_id,
				$members_fee->speed_class
			) ?></td>
		</tr>
		<?php endif ?>
		<?php if ($members_fee->phone_group_id): ?>
		<tr>
			<th><?php echo __('Phone group') ?></th>
			<td><?php echo html::anchor(
				'phone_groups/show/'.$members_fee->phone_group_id,
				$members_fee->phone_group
			) ?></td>
		</tr>
		<?php endif ?>
		<tr>
			<th><?php echo __('Contract') ?></th>
			<td><?php echo callback::contract_field($members_fee, 'contract_id') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Comment') ?></th>
			<td><?php echo $members_fee->comment ?></td>
		</tr>
	</table>
<?php else : ?>
	<table class="extended" cellspacing="0" style="float:left; width:360px;">
		<tr>
			<th colspan="2"><?php echo  __('Basic information') ?></th>
		</tr>
		<tr>
			<th><?php echo __('Service ID') ?></th>
			<td><?php echo $service->id ?></td>
		</tr>
		<tr>
			<th><?php echo __('Name') ?></th>
			<td><?php echo html::anchor('customer_settings/show_service/' . $service->id, $service_name) ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal invoice amount') ?></th>
			<td><?php echo $members_fee->minimal_invoice_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal fulfilment amount') ?></th>
			<td><?php echo $members_fee->minimal_fulfilment_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Amount') ?></th>
			<td><?php echo $members_fee->amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Benefit price') ?></th>
			<td><?php echo $members_fee->benefit_amount ? $members_fee->benefit_amount . " " . Settings::get('currency') : '' ?></td>
		</tr>
		<tr>
			<th><?php echo __('Benefit end') ?></th>
			<td><?php callback::date($members_fee, "benefit_date_end") ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal invoice amount') ?></th>
			<td><?php echo $members_fee->minimal_invoice_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Minimal fulfilment amount') ?></th>
			<td><?php echo $members_fee->minimal_fulfilment_amount ?> <?php echo Settings::get('currency') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Activation date') ?></th>
			<td><?php echo callback::date($members_fee, "activation_date") ?></td>
		</tr>
		<tr>
			<th><?php echo __('Deactivation date') ?></th>
			<td><?php echo callback::date($members_fee, "deactivation_date") ?></td>
		</tr>
		<tr>
			<th><?php echo __('Speed class') ?></th>
			<td><?php echo html::anchor(
				'speed_classes/show/'.$members_fee->speed_class_id,
				$members_fee->speed_class
			) ?></td>
		</tr>
		<?php if ($members_fee->phone_group_id): ?>
		<tr>
			<th><?php echo __('Phone group') ?></th>
			<td><?php echo html::anchor(
				'phone_groups/show/'.$members_fee->phone_group_id,
				$members_fee->phone_group
			) ?></td>
		</tr>
		<?php endif ?>
		<tr>
			<th><?php echo __('Contract') ?></th>
			<td><?php echo callback::contract_field($members_fee, 'contract_id') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Comment') ?></th>
			<td><?php echo $members_fee->comment ?></td>
		</tr>
	</table>
<?php endif ?>

<table class="extended" cellspacing="0" style="float:left; width:360px; margin-left: 50px;">
	<tr>
		<th colspan="2"><?php echo  __('Invoicing settings') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Invoicing') ?></th>
		<td><?php echo callback::boolean($members_fee, 'invoicing') ?></td>
	</tr>
	<?php if ($members_fee->invoicing): ?>
	<tr>
		<th><?php echo __('Automatic invoicing') ?></th>
		<td><?php echo callback::boolean($members_fee, 'invoicing_auto') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing period') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_period($members_fee->invoicing_period) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Due days') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_period($members_fee->due_days) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing type') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_type($members_fee->invoicing_type) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing grouped') ?> <?php echo help::hint('members_fees_invoicing_grouped') ?></th>
		<td><?php echo callback::boolean($members_fee, 'invoicing_grouped') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing with date') ?> <?php echo help::hint('members_fees_invoicing_with_date') ?></th>
		<td><?php echo callback::boolean($members_fee, 'invoicing_with_date') ?></td>
	</tr>
	<?php if ($members_fee->phone_group_id): ?>
	<tr>
		<th><?php echo __('Invoicing with number') ?> <?php echo help::hint('members_fees_invoicing_with_number') ?></th>
		<td><?php echo callback::boolean($members_fee, 'invoicing_with_number') ?></td>
	</tr>
	<?php endif ?>
	<?php endif ?>
</table>

<div class="clear"></div>
<br /><br />

<?php if($is_service && $service_fees) : ?>
	<h3><?php echo __('List of fees') ?></h3>
	<table class="main grid_table tablesorter" cellspacing="0">
		<thead>
			<tr>
				<th class="noprint header">ID</th>
				<th class="noprint header"><?= __('Name') ?></th>
				<th class="noprint header"><?= __('Activation date') ?></th>
				<th class="noprint header"><?= __('Deactivation date') ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($service_fees as $f): ?>
				<tr>
					<td><?= $f->id ?></td>
					<td><?= $f->name ?></td>
					<td><? callback::date($f, 'activation_date') ?></td>
					<td><? callback::date($f, 'deactivation_date') ?></td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>
<?php endif ?>

<div class="clear"></div>
<br /><br />
<?php if ($grid): ?>
<h3><?php echo __('List of all invoicing periods') ?></h3>
<?php echo $grid ?>
<?php endif ?>
