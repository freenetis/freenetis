<h2>
	<?php echo $headline ?>
</h2>

<br />
<table class="extended" cellspacing="0" id="con_test_table">
	<tr>
		<th><?php echo __('Provider') ?></th>
		<th><?php echo __('Status') ?></th>
	</tr>
<?php foreach ($providers as $provider): ?>
	<tr>
		<td><?php echo $provider ?></td>
		<td id="<?php echo $provider . '_status' ?>"><?php echo __('Loading') . '...' ?></td>
	</tr>
<?php endforeach; ?>
</table>