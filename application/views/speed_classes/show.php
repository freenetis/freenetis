<h2><?php echo $headline ?></h2>
<br />
<?php echo implode(' | ', $links) ?>
<br /><br />

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $speed_class->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $speed_class->name ?></td>
	</tr>
    <tr>
		<th><?php echo __('QoS ceil') . ' ' . help::hint('qos_ceil') ?></th>
		<td><?php echo callback::speed_class_ceil_field($speed_class, 'u_ceil') ?></td>
	</tr>
    <tr>
		<th><?php echo __('QoS rate') . ' ' . help::hint('qos_rate') ?></th>
		<td><?php echo callback::speed_class_rate_field($speed_class, 'u_rate') ?></td>
	</tr>
</table>
<br /><br />
<h3><?php echo __('IP addresses') ?></h3>
<?php echo $grid ?>
