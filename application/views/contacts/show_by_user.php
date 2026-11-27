<h2><?php echo __('User contacts'); ?></h2><br />
<p><?php echo __('Another contact information'); ?></p><br />
<?php echo $tables['contacts']; ?>

<?php if ($phone_invoices_enabled): ?>
<br /><br />
<h2><?php echo __('Private user contacts'); ?></h2><br />
<p><?php echo __('Private phone contacts of user, which are used in telephone invoices'); ?>.</p>
<p><?php echo __('Contacts can be added in telephone invoices.'); ?>.</p><br />

<?php if (isset($tables['private'])): ?>
	<?php echo $tables['private']; ?>
<?php endif; ?>
<?php endif ?>