<h2><?php echo $headline ?></h2><br />

<?php echo implode(' | ', $links) ?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $speed_class->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $speed_class->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Maximal speed') ?> <?php echo help::hint('qos_ceil') ?></th>
		<td><?php echo ($speed_class->d_ceil != $speed_class->u_ceil) ? network::speed($speed_class->d_ceil) . '/' . network::speed($speed_class->u_ceil) : network::speed($speed_class->d_ceil); ?></td>
	</tr>
		<tr>
		<th><?php echo __('Normal speed') ?> <?php echo help::hint('qos_normal') ?></th>
		<td><?php echo ($speed_class->d_normal != $speed_class->u_normal) ? network::speed($speed_class->d_normal) . '/' . network::speed($speed_class->u_normal) : network::speed($speed_class->d_normal); ?></td>
	</tr>
	<tr>
		<th><?php echo __('Minimal speed') ?> <?php echo help::hint('qos_rate') ?></th>
		<td><?php echo ($speed_class->d_rate != $speed_class->u_rate) ? network::speed($speed_class->d_rate) . '/' . network::speed($speed_class->u_rate) : network::speed($speed_class->d_rate); ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default for regular member') ?></th>
		<td><?php echo callback::boolean($speed_class, 'regular_member_default') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default for membership applicant') ?></th>
		<td><?php echo callback::boolean($speed_class, 'applicant_default') ?></td>
	</tr>
</table>