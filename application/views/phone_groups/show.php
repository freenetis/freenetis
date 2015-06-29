<h2><?php echo $headline ?></h2>
<?php	if ($this->acl_check_edit('Phone_groups_Controller', 'phone_groups'))
		{
			echo html::anchor('phone_groups/edit/' . $phone_group->id, __('Edit'));
			echo '<br />';
		}
?>
<br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $phone_group->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $phone_group->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Member') ?></th>
		<td><?php	if ($this->acl_check_edit('Members_Controller', 'members'))
						echo html::anchor('members/show/'.$member->id, $member->name);
					else
						echo $member->name;
		?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo callback::phone_group_type_field($phone_group, 'type') ?></td>
	</tr>
	<?php if ($phone_group->account_assignment_id): ?>
	<tr>
		<th><?php echo __('Account assignment') ?></th>
		<td><?php echo html::anchor(
			'account_assignments/show/'.$phone_group->account_assignment_id,
			$phone_group->account_assignment->name
		) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($phone_group->order_id): ?>
	<tr>
		<th><?php echo __('Order2') ?></th>
		<td><?php echo html::anchor(
			'orders/show/'.$phone_group->order_id,
			$phone_group->order->name
		) ?></td>
	</tr>
	<?php endif ?>
</table><br />

<div class="clear"></div>
	
<br /><br />
<h3><?php echo __('Phone numbers in group') ?></h3>
<?php	if ($this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
		{
			echo html::anchor('phone_groups/add_phone_number/' . $phone_group->id, 
								__('Add new phone number to group'), 
								array('title' => __('Add new number'), 
								'class' => 'popup_link'));
			echo '<br />';
		}
?>
<br />
<?php echo $ngrid ?>

<br /><br />
<h3><?php echo __('Phone invoices') ?></h3>
<br />
<?php echo $igrid ?>