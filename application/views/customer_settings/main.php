<h2><?php echo __('Customer section administration') ?></h2>

<?php if(isset($this->sections)): ?>
<ul class="tabs">
		<?php foreach ($this->sections as $section => $name): ?>
		<li class="ui-corner-all<?php echo ($current == $section) ? ' current' : '' ?>"><a id="<?php echo $section ?>-link" href="<?php echo url_lang::base().'customer_settings/'.$section ?>"><?php echo $name ?></a></li>
		<?php endforeach; ?>
		
</ul>
<?php else: ?>
</br>
<?php endif ?>

<div id="settings-content" class="clear">

<!-- <h3><?php echo $headline ?></h3> -->


<?php echo (isset($warning) && $warning != '') ? '<p class="red">'.$warning.'</p><br />' : '' ?>

<?php echo (isset($description) && $description != '') ? '<p>'.$description.'</p><br />' : '' ?>

<?= isset($links) && count($links) ? implode(' | ', $links) . "<br />" : '' ?>
<br />
<?php echo $content ?>


<?php echo (isset($additional_info) && $additional_info != '') ? '<br /><br />'.$additional_info : '' ?>

</div>
