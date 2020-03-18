<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */?>
<h2><?php echo $headline ?></h2>
<?php echo $links ?>
<?php
if (Files_Controller::file_acl_check_edit($file->id))
{
		echo ' | ';
		echo html::anchor('files/show_permissions/' . $file->id, __('Edit permissions laws for file'),
				array('title' => __('Edit permissions laws for file'), 'class' => 'nopopup_link'));
}
?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Details') ?></th>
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
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $file->comment ?></td>
	</tr>
	<tr>
		<th><?php echo __('File category') ?></th>`
		<td><?php
			if (!empty($file->file_category_id))
			{
					if ($this->acl_check_view('File_category_Controller', 'file_category'))
					{
							echo html::anchor('file_categories/show/' . $file->file_category_id,
									$file->file_category->get_enum_type());
					}
					else
					{
							echo $file->file_category->get_enum_type();
					}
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
		<td><?php
			if ($this->acl_check_view('Users_Controller', 'users', $file->creator->member_id))
			{
					echo html::anchor('users/show/' . $file->creator->id,
							$file->creator->name . ' ' .
							$file->creator->surname);
			}
			else
			{
					echo $file->creator->name . ' ' . $file->creator->surname;
			}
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
