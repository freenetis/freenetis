<h2><?php echo $headline ?></h2>
<?php echo $links ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Details') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $file->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $file->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('File category') ?></th>
		<td><?php	if (!empty($file->file_category_id))
					{
						if ($this->acl_check_view('File_category_Controller', 'file_category'))
							echo html::anchor ('file_categories/show/' . $file->file_category_id,
												$file->file_category->name);
						else
							echo $file->file_category->name;
					}
					else
					{
						echo __('Root category');
					}
					?></td>
	</tr>
	<tr>
		<th><?php echo __('Mime') ?></th>
		<td><?php echo $file->mime ?></td>
	</tr>
	<tr>
		<th><?php echo __('Size') ?></th>
		<td><?php echo network::size2($file->size) ?></td>
	</tr>
	<tr>
		<th><?php echo __('SHA-1 Hash') ?></th>
		<td><?php echo bin2hex($file->hash) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Added') ?></th>
		<td><?php echo $file->created ?></td>
	</tr>
	<tr>
		<th><?php echo __('Added by') ?></th>
		<td><?php	if ($this->acl_check_view('Users_Controller', 'users', $file->creator->member_id))
						echo html::anchor('users/show/' . $file->creator->id, 
											$file->creator->name . ' ' . 
											$file->creator->surname);
					else
						echo $file->creator->name . ' ' . $file->creator->surname;
				?></td>
	</tr>
<?php if (!empty($file->edited)): ?>
	<tr>
		<th><?php echo __('Edited') ?></th>
		<td><?php echo $file->edited ?></td>
	</tr>
<?php endif; ?>
</table>
<div class="clear"></div>
