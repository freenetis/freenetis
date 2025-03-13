<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $fee_group->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $fee_group->name ?></td>
	</tr>
</table>
<div class="clear"></div>
<br /><br />

<?php if ($fees_grid): ?>
<h3><?php echo __('List of all fees with this group') ?></h3>
<br />
<?php echo $fees_grid ?>
<br /><br />
<?php endif ?>

<?php if ($address_points_grid): ?>
<h3><?php echo __('List of all address points with this group') ?></h3>
<?php echo $address_points_grid ?>
<?php endif ?>
