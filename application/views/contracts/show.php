<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br><br>

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $contract->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Number') ?></th>
		<td><?php echo $contract->number ?></td>
	</tr>
	<tr>
		<th><?php echo __('Order number2') ?></th>
		<td><?php echo $contract->order_number ?></td>
	</tr>
</table>