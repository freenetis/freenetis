<h2><?php echo $headline ?></h2>
<br />

<?php foreach ($grids as $label => $grid): ?>
<h3><?php echo __($label) ?></h3>
<?php echo $grid ?>
<br /><br />
<?php endforeach ?>