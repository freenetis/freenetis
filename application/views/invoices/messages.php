<h2><?php echo $headline ?></h2>

<br />

<table class="extended" cellspacing="0" style="float:left; width:720px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $invoice_msg->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Message type') ?></th>
		<td><?php echo __($invoice_msg->type) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Sent by user') ?></th>
		<td><?php echo $invoice_msg->name?></td>
	</tr>
	<tr>
		<th><?php echo __('Attachments') ?></th>
                <td>
                    <?php if($file && $file->id) : ?>
                    <?= html::anchor('files/show/' . $file->id, $file->name . ' (' . network::size2($file->size) . ')');?>
                    <?php endif ?>
                </td>
	</tr>
	<tr>
		<th><?php echo __('Send date') ?></th>
		<td><?php echo $invoice_msg->date ?></td>
	</tr>
</table>
<tr/>
<tr/>

<?php if (!empty($invoice_msg->phones)) : ?>
<table class="extended" cellspacing="0" style="float:left; margin-top:15px; width:720px;">
	<tr>
		<th colspan="2"><?php echo  __('Message detail') . " [SMS]" ?></th>
	</tr>

	<tr>
		<th><?php echo __('Phones') ?></th>
		<td><?php echo $invoice_msg->phones ?></td>
	</tr>
        <tr>
                <th><?php echo __('SMS text') ?></th>
		<td><?php echo $invoice_msg->sms_text ?></td>
        </tr>

</table><br />
<?php endif ?>


<?php if (!empty($invoice_msg->emails)) : ?>
<table class="extended" cellspacing="0" style="float:left; margin-top:15px; width:720px;">
	<tr>
		<th colspan="2"><?php echo  __('Message detail') . " [E-mail]" ?></th>
	</tr>

	<tr>
		<th><?php echo __('Emails') ?></th>
		<td><?php echo $invoice_msg->emails ?></td>
	</tr>
        <tr>
                <th><?php echo __('Email text') ?></th>
		<td><?php echo $invoice_msg->email_text ?></td>
        </tr>

</table><br />

<?php endif ?>

