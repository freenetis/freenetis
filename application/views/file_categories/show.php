<h2><?php echo $headline ?></h2>
<?php echo $links ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $file_category->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $file_category->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Subcategories count') ?></th>
		<td><?php echo $subcategories_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('File count') ?></th>
		<td><?php echo $file_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Size') ?></th>
		<td><?php echo network::size2($file_size, true, '') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Create date') ?></th>
		<td><?php echo $file_category->created ?></td>
	</tr>
		<tr>
		<th><?php echo __('Created by') ?></th>
		<td><?php	if ($this->acl_check_view('Users_Controller', 'users', $file_category->creator->member_id))
						echo html::anchor('users/show/' . $file_category->creator_id, 
											$file_category->creator->name . ' ' . 
											$file_category->creator->surname);
					else
						echo $file_category->creator->name . ' ' . $file_category->creator->surname;
				?></td>
	</tr>
<?php if (!empty($file_category->edited)): ?>
	<tr>
		<th><?php echo __('Edited') ?></th>
		<td><?php echo $file_category->edited ?></td>
	</tr>
<?php endif; ?>
</table>
<div class="clear"></div>
