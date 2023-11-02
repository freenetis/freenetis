<h2><?php echo $headline ?></h2>
<br />
<?php echo implode(' | ', $links) ?>
<br /><br />

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $speed_group->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Parent') ?></th>
		<td><?php echo $speed_group->speed_group->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $speed_group->name ?></td>
	</tr>
    <tr>
		<th><?php echo __('QoS ceil') . ' ' . help::hint('qos_ceil') ?></th>
		<td><?php echo callback::speed_class_ceil_field($speed_group, 'u_ceil') ?></td>
	</tr>
</table>

<br><br>
<h3><?php echo __('Children speed groups') ?></h3>
<?php echo $grid ?>

<br><br>
<h3><?php echo __('Subnets') ?></h3>
<?php echo $subnet_grid ?>