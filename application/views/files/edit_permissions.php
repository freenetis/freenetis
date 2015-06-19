<h2><?php echo $headline ?></h2>
<br />

<form action="<?php echo url_lang::base() ?>files/edit_permissions/<?php echo $file->id ?>?noredirect=0" class="form nopopup" method="post" novalidate="novalidate">
	<ul id="file-permission-tree">
	</ul>
<button type="submit" class="submit" name="submit_button"><?php echo __('Save') ?></button></form>

