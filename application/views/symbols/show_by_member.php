<h2><?php echo $headline ?></h2>
<br />

<?php if(isset($variable_symbols_grid)): ?>
<h3><?php echo __('Variable symbols') ?></h3>
<?php echo $variable_symbols_grid ?>
<br /><br />
<?php endif ?>

<?php if(isset($specific_symbols_grid)): ?>
<h3><?php echo __('Specific symbols') ?></h3>
<?php echo $specific_symbols_grid ?>
<?php endif ?>