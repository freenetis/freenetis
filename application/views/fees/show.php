<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:100%;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $fee->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo $fee->enabled ? __('Active') : __('Inactive') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $fee->get_name() ?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo $fee_type ?></td>
	</tr>
	<tr>
		<th><?php echo __('VAT rate') ?></th>
		<td><?php echo Vat_rate_Model::get_vat_rate_type($fee->vat_rate_type) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default amount') ?> <?php echo help::hint('fees_default_amount') ?></th>
		<td><?php echo $fee->default_amount ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default duration') ?> <?php echo help::hint('fees_default_duration') ?></th>
		<td><?php echo $fee->default_duration ?></td>
	</tr>
<?php if ($fee->speed_class_id): ?>
	<tr>
		<th><?php echo __('Speed class') ?></th>
		<td><?php echo html::anchor(
			'speed_classes/show/' . $fee->speed_class_id,
			$fee->speed_class
		) ?></td>
	</tr>
<?php endif ?>
<?php if (!is_null($fee->cto_connection_type_id)): ?>
	<tr>
		<th><?php echo __('Connection type according to CTO') ?></th>
		<td><?php echo html::anchor(
			'cto_connection_types/show/' . $fee->cto_connection_type_id,
			$fee->cto_connection_type
) ?></td>
	</tr>
<?php endif ?>
	<tr>
		<th><?php echo __('Default invoicing') ?> <?php echo help::hint('fees_default_invoicing') ?></th>
		<td><?php echo callback::boolean($fee, 'default_invoicing') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default automatic invoicing') ?> <?php echo help::hint('fees_default_invoicing_auto') ?></th>
		<td><?php echo callback::boolean($fee, 'default_invoicing_auto') ?></td>
	</tr>
	<?php if ($fee->default_invoicing_period): ?>
	<tr>
		<th><?php echo __('Default invoicing period') ?> <?php echo help::hint('fees_default_invoicing_period') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_period(
			$fee->default_invoicing_period
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($fee->default_invoicing_type): ?>
	<tr>
		<th><?php echo __('Default invoicing type') ?> <?php echo help::hint('fees_default_invoicing_type') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_type(
			$fee->default_invoicing_type
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($fee->default_invoicing_grouped_type): ?>
	<tr>
		<th><?php echo __('Default grouping items') ?> <?php echo help::hint('fees_default_invoicing_grouped_type') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_grouped_type(
			$fee->default_invoicing_grouped_type
		) ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Default invoicing with date') ?> <?php echo help::hint('fees_default_invoicing_with_date') ?></th>
		<td><?php echo callback::boolean(
			$fee,
			'default_invoicing_with_date'
		) ?></td>
	</tr>
	<?php if ($fee->default_account_assignment_id): ?>
	<tr>
		<th><?php echo __('Default account assignment') ?> <?php echo help::hint('fees_default_account_assignment') ?></th>
		<td><?php echo html::anchor(
			'account_assignments/show/' . $fee->default_account_assignment_id,
			$fee->default_account_assignment
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($fee->default_order_id): ?>
	<tr>
		<th><?php echo __('Default order') ?> <?php echo help::hint('fees_default_order') ?></th>
		<td><?php echo html::anchor(
			'orders/show/' . $fee->default_order_id,
			$fee->default_order
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($fee->has_default_discount()): ?>
	<tr>
		<th><?php echo __('Default discount') ?> <?php echo help::hint('fees_default_discount') ?></th>
		<td><?php
			echo $fee->default_discount_amount . ' ' . Settings::get('currency') . ', ';

			if ($fee->default_discount_months)
				echo __('Discount length in months') . ': ' . $fee->default_discount_months;
			else
				echo __('Discount valid until') . ' ' . date::pretty($fee->default_discount_end_date);
		?></td>
	</tr>
	<?php endif ?>
	<?php if ($fee->note): ?>
	<tr>
		<th><?php echo __('Note') ?></th>
		<td><?php echo str_replace("\n", "<br>", $fee->note) ?></td>
	</tr>
	<?php endif ?>
</table>
<div class="clear"></div>
<br /><br />

<?php if ($grid): ?>
<h3><?php echo __('List of all tariffs') ?></h3>
<br />
<?php echo $grid ?>
<?php endif ?>
