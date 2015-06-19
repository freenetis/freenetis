<h2><?php echo $headline ?></h2>
<br />

<form action="<?php echo url_lang::base() ?>file_categories/edit_permissions/<?php echo $file_category->id ?>?noredirect=0" class="form nopopup" method="post" novalidate="novalidate">
	<ul id="file-category-permission-tree">
	</ul>
<button type="submit" class="submit" name="submit_button"><?php echo __('Save') ?></button></form>
