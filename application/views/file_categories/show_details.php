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
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Number of subcategories') ?></th>
		<td><?php echo $subcategories_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Number of files') ?></th>
		<td><?php echo $file_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Size') ?></th>
		<td><?php echo network::size2($file_size) ?></td>
	</tr>
	<tr>
		<th colspan="2"><?php echo __('Hidden') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Number of subcategories') ?></th>
		<td><?php echo $hidden_subcategories_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Number of files') ?></th>
		<td><?php echo $hidden_file_count ?></td>
	</tr>
	<tr>
		<th><?php echo __('Size') ?></th>
		<td><?php echo network::size2($hidden_file_size) ?></td>
	</tr>
</table>
<div class="clear"></div>
