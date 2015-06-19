<h2><?php echo $headline ?></h2>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
<?php	if (!empty($file_category)): ?>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $file_category->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $file_category->name ?></td>
	</tr>
<?php	endif; ?>
	<tr>
		<th><?php echo __('Subcategories count') ?></th>
		<td><?php echo $hidden_subcategories_count . ' (' . 
						($hidden_subcategories_count - $subcategories_count) . 
						' ' . __('hidden') . ')' ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('File count') ?></th>
		<td><?php echo $hidden_file_count . ' (' . 
						($hidden_file_count - $file_count) . 
						' ' . __('hidden') . ')' ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Size') ?></th>
		<td><?php echo network::size2($hidden_file_size, true, '') . ' (' . 
						network::size2($hidden_file_size - $file_size, true, '') . 
						' ' . __('hidden') . ')' ?>
		</td>
	</tr>
</table>
<div class="clear"></div>
