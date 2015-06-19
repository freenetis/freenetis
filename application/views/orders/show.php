<h2><?php echo $headline ?></h2>
<br /><?php

$links = array();

if ($this->acl_check_edit('Orders_Controller', 'order'))
{
	$links[] = html::anchor('orders/edit/'.$order->id, __('Edit'));
}

if ($this->acl_check_delete('Orders_Controller', 'order'))
{
	$links[] = html::anchor('orders/delete/'.$order->id, __('Delete'), array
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
		<td><?php echo $order->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $order->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo Order_Model::get_state($order->state) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $order->comment ?></td>
	</tr>
</table>

<?php if (count($order->external_ids)): ?>
<table class="extended" cellspacing="0" style="margin-left: 30px; float:left; width: 360px;">
	<tr>
		<th colspan="2"><?php echo __('External IDs') ?></th>
	</tr>
<?php foreach ($order->external_ids as $external_id): ?>
	<tr>
		<th><?php echo External_id_Model::get_type($external_id->type) ?></th>
		<td><?php echo $external_id->value ?></td>
	</tr>
<?php endforeach ?>
</table>
<?php endif ?>