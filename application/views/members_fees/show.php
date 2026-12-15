<h2><?php echo $headline ?></h2>

<?php
$links = array();

$links[] = html::anchor('members_fees/edit/' . $members_fee->id, __('Edit'));
		
$links[] = html::anchor('members_fees/delete/' . $members_fee->id, __('Delete'), array('class' => 'delete_link'));


if ($members_fee->is_infinity())
{
	$links[] = html::anchor('members_fees/end/' . $members_fee->id, __('End'), array('class' => 'popup_link'));

	$links[] = html::anchor('members_fees/add/' . $members_fee->id, __('Duplicate'), array('class' => 'popup_link'));
}
else
{
	$links[] = html::anchor('members_fees/add/' . $members_fee->id, __('Append'), array('class' => 'popup_link'));
}

echo implode(' | ', $links);
?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $members_fee->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('OKU code') ?></th>
		<td><?php echo callback::oku_code($members_fee, 'oku_code') . 
		$members_fee->oku_code ? 
			(" " . html::anchor('members_fees/send_oku_code/' . $members_fee->id, html::image(array('src' => url::base().'media/images/icons/write_email.png', 'title' => __('Send oku code'), 'style' => 'width:16px; height:16px; border-width: 0px 0px 0px 0px; border-spacing: 0px;')))) 
			: ''; ?></td>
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
		<th><?php echo __('Amount') ?></th>
		<td><?php echo $members_fee->amount ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<?php if ($members_fee->has_discount()): ?>
	<tr>
		<th><?php echo __('Price after discount') ?></th>
		<td><?php echo $members_fee->discount_amount ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Discount valid until') ?></th>
		<td><?php echo $members_fee->discount_end_date ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Activation date') ?></th>
		<td><?php echo $members_fee->activation_date ?></td>
	</tr>
	<?php if (!$members_fee->is_infinity()): ?>
	<tr>
		<th><?php echo __('Deactivation date') ?></th>
		<td><?php echo $members_fee->deactivation_date ?></td>
	</tr>
	<?php endif ?>
	<?php if ($members_fee->fee->speed_class_id): ?>
	<tr>
		<th><?php echo __('Speed class') ?></th>
		<td><?php echo html::anchor(
			'speed_classes/show/'.$members_fee->fee->speed_class_id,
			$members_fee->fee->speed_class
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($members_fee->fee->cto_connection_type): ?>
	<tr>
		<th><?php echo __('Connection type according to CTO') ?></th>
		<td><?php echo $members_fee->fee->cto_connection_type->name ?></td>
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
	<tr>
		<th><?php echo __('Additional data') ?></th>
		<td><?php echo $members_fee->data ?></td>
	</tr>
</table>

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
<?php if ($grid): ?>
<h3><?php echo __('List of all invoicing periods') ?></h3>
<?php echo $grid ?>
<?php endif ?>
