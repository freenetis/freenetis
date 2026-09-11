<h2><?php echo $headline ?></h2>
<?php echo implode(' | ', $links) ?>
<br /><br />
<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $approval_template->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $approval_template->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $approval_template->comment ?></td>
	</tr>
</table>
<br /><br />
<h3><?php echo __('Template items') ?></h3>
<?php echo $items_grid ?>