<h2><?php echo __('Show e-mail message') ?></h2>

<br />
<table class="extended" style="margin-right:10px; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('About e-mail message') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $email->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Receiver') ?></th>
		<td><?php echo $email->to ?></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo $this->state($email, null) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date and time of send') ?></th>
		<td><?php echo $email->send_time ?></td>
	</tr>
	<tr>
		<th><?php echo __('Date and time of read') ?></th>
		<td><?php echo $email->read_time ?></td>
	</tr>
	<tr>
		<th><?php echo __('Subject') ?></th>
		<td><?php echo $email->subject ?></td>
	</tr>
	<tr>
		<th><?php echo __('Sender') ?></th>
		<td><?php echo $email->from ?></td>
	</tr>
<?php	if (count($email->files)): ?>
	<tr>
		<th rowspan="<?php echo count($email->files) ?>"><?php echo __('Attachments') ?></th>
	<?php	$first = true;
	
			foreach ($email->files as $file)
			{
				if ($first)
				{
					$row = '';
					$first = false;
				}
				else
				{
					$row = '<tr>';
				}
				
				$row .= '<td>';
				
				if (Controller::instance()->acl_check_view('Files_Controller', 'files') ||
						Files_Controller::file_acl_check_view($file->id))
				{
					$row .= html::anchor('files/show/' . $file->id, $file->name . ' (' . network::size2($file->size) . ')');
				}
				else
				{
					$row .= $file->name . ' (' . network::size2($file->size) . ')';
				}
				
				$row .= '</td></tr>';
				
				echo $row;
			}
		?>
	</tr>
<?php	endif; ?>
</table>

<br />
<br />

<table class="extended" style="margin-right:10px; width:730px;">
	<tr>
		<th colspan="2"><?php echo __('Text') ?></th>
	</tr>
	<tr>
		<td><div style='padding:1em'><?php echo $email->body ?></div></td>
	</tr>
</table>

