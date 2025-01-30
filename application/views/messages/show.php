<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br />
<br />
<table class="extended">
	<tr>
		<th colspan="2"><?php echo __('About notification message') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Message name') ?></th>
		<td><?php echo $message->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('User-cancelable') ?></th>
		<td><?php echo callback::boolean($message, 'self_cancel') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Ignore whitelist') ?></th>
		<td><?php echo callback::boolean($message, 'ignore_whitelist') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Modern design') ?></th>
		<td><?php echo callback::boolean($message, 'include_envelope') ?></td>
	</tr>
</table>
<br>

<?php 
	if($message->include_envelope) $message->add_envelope();
?>

<table class="extended">
	<?php if (module::e('redirection') && $message->text): ?>
	<tr>
		<th><?php echo __('Content of the message for redirection') ?></th>
		<td class="notification_message_content"><?php echo $message->text ?></td>
	</tr>
	<?php endif ?>
	<?php if (module::e('email') && $message->email_text): ?>
	<tr>
		<th><?php echo __('Content of the message for E-mail') ?></th>
		<td class="notification_message_content"><?php echo $message->email_text ?></td>
	</tr>
	<?php endif ?>
	<?php if (module::e('sms') && $message->sms_text): ?>
	<tr>
		<th><?php echo __('Content of the message for SMS') ?></th>
		<td class="notification_message_content"><?php echo $message->sms_text ?></td>
	</tr>
	<?php endif ?>
</table>
