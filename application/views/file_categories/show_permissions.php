<?php
defined('SYSPATH') or die('No direct script access.');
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
 */
?>
<h2><?php echo $headline ?></h2>
<br />
<?php echo html::anchor('file_categories/add_permission/' . $file_category->id, __('Add new permission'), array('title' => __(' Add new permission'), 'class' => 'popup_link')); ?>
<br /><br />
<?php
echo $permissions_grid;
?>