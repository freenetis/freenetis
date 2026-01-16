<h2><?php echo __('User contacts'); ?></h2><br />
<p><?php echo __('Another contact information'); ?></p><br />
<?php echo $grid_contacts; ?>

<?php if ($phone_invoices_enabled): ?>
<br /><br />
<h2><?php echo __('Private user contacts'); ?></h2><br />
<p><?php echo __('Private phone contacts of user, which are used in telephone invoices'); ?>.</p>
<p><?php echo __('Contacts can be added in telephone invoices.'); ?>.</p><br />

<?php if (!empty($grid_private_contacts)): ?>
	<?php echo $grid_private_contacts; ?>
<?php endif; ?>
<?php endif ?>