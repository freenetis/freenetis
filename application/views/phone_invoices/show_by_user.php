<h2><?php echo __('Phone invoices of user') . '&nbsp;' . $user->name . 
				'&nbsp;' . $user->surname ?></h2>
<br />

<?php	if (!empty($pgrid)): ?>
			<h3><?php echo __('Private phone numbers') ?></h3>
			<br/>
			<?php echo $pgrid ?>
			<br/>
<?php	endif ?>

<?php	if (!empty($cgrid)): ?>
			<h3><?php echo __('Company phone numbers') ?></h3>
			<br/>
			<?php echo $cgrid ?>
			<br/>
<?php	endif ?>
