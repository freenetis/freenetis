<h2><?php echo __('Show SMS message') ?></h2>
<?php echo implode(' | ', $links) ?><br>

<br />
<table class="extended" style="margin-right:10px; float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('About SMS') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $sms_message->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Author') ?></th>
		<td><?php echo html::anchor('users/show/' . $user->id, $user->get_full_name()); ?></td>
	</tr>
	<tr>
		<th><?php echo __('Create date') ?></th>
		<td><?php echo $sms_message->stamp ?></td>
	</tr>
	<tr>
		<th><?php echo __('Send date') ?></th>
		<td><?php echo $sms_message->send_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('Sender') ?></th>
		<td><?php if ($sms_message->sender_id): ?>
		<?php echo html::anchor(
			'users/show/' . $sms_message->sender_id,
			$sms_message->sender->name.' '.$sms_message->sender->surname
		) ?> (<?php echo $sms_message->sender_number ?>)
		<?php else: ?>
		<?php echo $sms_message->sender_number ?>
		<?php endif ?></td>
	</tr>
	<tr>
		<th><?php echo __('Receiver') ?></th>
		<td><?php if ($sms_message->receiver_id): ?>
		<?php echo html::anchor(
			'users/show/' . $sms_message->receiver_id,
			$sms_message->receiver->name.' '.$sms_message->receiver->surname
		) ?> (<?php echo $sms_message->receiver_number ?>)
		<?php else: ?>
		<?php echo $sms_message->receiver_number ?>
		<?php endif ?></td>
	</tr>
</table>

<table class="extended" cellspacing="0" style="width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Login data') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><b><?php echo ($sms_message->type == Sms_message_Model::RECEIVED) ? __('Received message') : __('Sent message'); ?></b></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php callback::sms_state($sms_message, null) ?></td>
	</tr>
        <?php if ($sms_message->state == Sms_message_Model::SENT_DELIVERED): ?>
	<tr>
		<th><?php echo __('Delivery date') ?></th>
		<td><?= $sms_message->delivered_date ?></td>
	</tr>
        <?php endif ?>
	<?php if ($sms_message->state == Sms_message_Model::SENT_FAILED): ?>
	<tr>
		<th><?php echo __('Error message') ?></th>
		<td><?php echo __($sms_message->error_message) ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Gateway') ?></th>
		<td><?php echo Sms::get_driver_name($sms_message->driver) ?></td>
	</tr>
	<?php if($sms_message->state == Sms_message_Model::SENT_OK): ?>
	<tr>
		<th><?php echo __('Count of parts') ?></th>
		<td><?php echo $sms_message->parts ?></td>
	</tr>
	<tr>
		<th><?php echo __('Billed') ?></th>
		<td><?php echo $sms_message->billed ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<?php endif ?>
</table>

<br />
<br />

<table class="extended" style="margin-right:10px; float:left; width:730px;">
	<tr>
		<th colspan="2"><?php echo __('Text') ?></th>
	</tr>
	<tr>
		<td><?php echo $sms_message->text ?></td>
	</tr>
</table>
