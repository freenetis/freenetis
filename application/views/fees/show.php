<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $fee->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $fee->get_name() ?></td>
	</tr>
	<tr>
		<th><?php echo __('Fee') ?></th>
		<td><?php echo $fee->fee ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo $fee_type ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date from') ?></th>
		<td><?php echo $fee->from ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date to') ?></th>
		<td><?php echo $fee->to ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default duration') ?></th>
		<td><?php echo $fee->default_duration ?></td>
	</tr>
	<?php if ($fee->speed_class_id): ?>
	<tr>
		<th><?php echo __('Speed class') ?></th>
		<td><?php echo html::anchor('speed_classes/show/'.$fee->speed_class_id, $fee->speed_class) ?></td>
	</tr>
	<?php endif ?>
</table>
<div class="clear"></div>
<br /><br />
<?php if ($grid): ?>
<h3><?php echo __('List of all tariffs') ?></h3>
<?php echo $grid ?>
<?php endif ?>