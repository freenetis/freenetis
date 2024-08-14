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
if (File_categories_Controller::file_cat_acl_check_edit($file_category->id))
{
		if ($links != NULL)
		{
				echo ' | ';
		}
		echo html::anchor('file_categories/show_permissions/' . $file_category->id, __('Edit permissions laws for file category'),
				array('title' => __(' Edit permissions laws'), 'class' => 'nopopup_link'));
}
?>
<br /><br />


<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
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
		<th><?php echo __('Type') ?></th>
		<td><?php echo $file_category->get_enum_type() ?></td>
	</tr>
	<tr>
		<th><?php echo __('Create date') ?></th>
		<td><?php echo $file_category->created ?></td>
	</tr>
</table>
<div class="clear"></div>
