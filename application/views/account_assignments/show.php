<h2><?php echo $headline ?></h2>
<br /><?php

$links = array();

if ($this->acl_check_edit('Account_assignments_Controller', 'account_assignment'))
{
	$links[] = html::anchor('account_assignments/edit/'.$account_assignment->id, __('Edit'));
}

if ($this->acl_check_delete('Account_assignments_Controller', 'account_assignment'))
{
	$links[] = html::anchor('account_assignments/delete/'.$account_assignment->id, __('Delete'), array
	(
		'class' => 'delete_link'
	));
}

echo implode(' | ', $links);
?><br /><br />

<table class="extended" cellspacing="0" style="float:left; width: 360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic data') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $account_assignment->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $account_assignment->name ?></td>
	</tr>
</table>

<?php if (count($account_assignment->external_ids)): ?>
<table class="extended" cellspacing="0" style="margin-left: 30px; float:left; width: 360px;">
	<tr>
		<th colspan="2"><?php echo __('External IDs') ?></th>
	</tr>
<?php foreach ($account_assignment->external_ids as $external_id): ?>
	<tr>
		<th><?php echo External_id_Model::get_type($external_id->type) ?></th>
		<td><?php echo $external_id->value ?></td>
	</tr>
<?php endforeach ?>
</table>
<?php endif ?>

<div style="clear: both"></div>

<br /><br />

<h3><?php echo __('Accounting') ?></h3>

<?php echo $grid ?>