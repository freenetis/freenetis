<h2><?php echo $headline ?></h2>
<?php echo html::anchor('ticket_system/edit/' . $ticket->id, __('Edit')) . ' | ' ?>
<?= "\t" . html::anchor('ticket_system/change_ticket_state/' . $ticket->id, __('Change state'), array('class' => 'popup_link')) . ' | ' ?>
<?php if($is_active_watching) : ?>
	<?= html::anchor('ticket_system/toggle_watcher/' . $ticket->id, __('Turn off ticket watching'))?> <img src="<?=(url::base() . 'media/images/states/active.png')?>" title='<?=__('Active')?>'>
<?php else : ?>
	<?= html::anchor('ticket_system/toggle_watcher/' . $ticket->id, __('Turn on ticket watching'))?> <img src="<?=(url::base() . 'media/images/states/inactive.png')?>" title='<?=__('Inactive')?>'> 
 <?php endif ?>
<?php if(module::e('mobile_app') && Settings::get('notification_phone_enabled')): ?>
	| <?= html::anchor('ticket_system/send_to_device/' . $ticket->id, __('Send to the device'), array("class" => "popup_link")) ?>
<?php endif ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px; margin-right: 10px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $ticket->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Subject') ?></th>
		<td><b><?php echo $ticket->title ?></b></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo callback::ticket_state_field($ticket, 'state') ?></td>
	</tr>
	<?php if(Settings::get('works_enabled')) : ?>
	</tr>
		<th><?php echo __('Work report') ?></th>
			<td><?php if(count($ticket->job_reports)) : ?>
				<label style="color: green;"><?= html::anchor(url_lang::base() . "work_reports/show/" . $ticket->job_reports[0]->id, __('Show')) ?></label></td> 
				<?php else : ?>
					<label style="color:red;"><?= __('Not exists')  ?></label>
				<?php endif ?>
	</tr>
	<tr>
		<th><?= __("Work report state") ?></th>
		<td><?php if(count($ticket->job_reports)) : ?>
			<?php echo callback::work_report_state($ticket->job_reports[0], 'state') ?>
			&nbsp;<?= html::anchor(url_lang::base() . "work_reports/change_report_state/" . $ticket->job_reports[0]->id, __("Edit"), ['class' => 'popup_link']) ?>
			<?php endif ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Priority') ?></th>
		<?php if($ticket->priority === Ticket_Model::PRIORITY_HIGH) : ?>
		<td><b style="color: red;"><?php echo $priority ?></b></td>
		<?php else : ?>
		<td><b><?php echo $priority ?></b></td>
		<?php endif ?>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
                <td><b><?php echo callback::ticket_type_field($ticket, 'type') ?></b></td>
	</tr>
	<tr>
		<th><?php echo __('Email communication') ?></th>
		<td><?php echo callback::email_communication($ticket, 'email_queue_id') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $ticket->comment ?></td>
	</tr>
	<tr>
		<th><?php echo __('Added by') ?></th>
		<td><?php echo $ticket->user->name . " " . $ticket->user->surname ?></td>
	</tr>
	<tr>
		<th><?php echo __('Duration') ?></th>
		<td><?php echo $ticket->duration ? $ticket->duration . 'h' : '' ?></td>
	</tr>
	<tr>
		<th><?php echo __('Created') ?></th>
		<td><?php echo callback::datetime($ticket, 'create_date') ?></td>
	</tr>
	<?php if($ticket->state === Ticket_Model::STATE_WAITING) : ?>
	<tr>
		<th><?php echo __('Auto-close');?></th>
		<td><b><?php echo callback::datetime($ticket, 'auto_close_date') ?></b></td>
	</tr>
	<?php endif ?>
	<?php if($ticket->state !== Ticket_Model::STATE_NEW) : ?>
	<tr>
		<th><?php echo __('Planned from');?></th>
		<td><?php echo callback::datetime($ticket, 'planned_date_start') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Planned to');?></th>
		<td><?php echo callback::datetime($ticket, 'planned_date_end') ?></td>
	</tr>
	<?php endif ?>
	<?php if($ticket->state === Ticket_Model::STATE_AGREED ||
			$ticket->state === Ticket_Model::STATE_IN_PROGRESS || 
			$ticket->state === Ticket_Model::STATE_DONE ||
			$ticket->state === Ticket_Model::STATE_FOR_INVOICING || 
			$ticket->state === Ticket_Model::STATE_MAKE_CONTRACT) : ?>
		<tr>
			<th style="min-width: 100px;"><?php echo __('Agreed on');?></th>
			<td><?php echo callback::ticket_agreed_date_field($ticket, 'agreed_date') ?></td>
		</tr>
	<?php endif ?>
	<?php if($ticket->state === Ticket_Model::STATE_DONE || 
			$ticket->state === Ticket_Model::STATE_FOR_INVOICING || 
			$ticket->state === Ticket_Model::STATE_MAKE_CONTRACT) : ?>
	<tr>
		<th><?php echo __('Date of completion'); ?></th>
		<td><?php echo callback::datetime($ticket, 'done_date') ?></td>
	</tr>
	<?php endif ?>
	
</table> 

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th><?php echo  __('Contact information') ?></th>
                <th>
                        <table style="float: right">
				<tr>
					<td style="border: none; padding: 0;">
						<a href="http://mapy.cz?q=<?php echo urlencode($map_query) ?>&z=18" target="_blank" style="float: right; text-decoration: none;">
							<?php echo html::image(array
								(
									'width'		=> 16,
									'height'	=> 16,
									'alt'		=> 'Map ico',
									'src'		=> 'media/images/icons/map_icon.gif',
									'style'		=> 'margin-right: 5px; vertical-align:middle; border: none;'
								)) . __('Map') ?>
						</a>
					</td>
					<?php if ($this->acl_check_view('Address_points_Controller', 'address_point')): ?>
					<td style="border: none; padding: 0 0 0 10px;">
						<a href="<?php echo url_lang::base() ?>address_points/show/<?php echo $ticket->address_point->id ?>" style="float: right; text-decoration: none;" class="popup_link">
							<?php echo html::image(array
								(
									'width'		=> 16,
									'height'	=> 16,
									'alt'		=> 'Address point ico',
									'src'		=> 'media/images/icons/address_point.png',
									'style'		=> 'margin-right: 5px; vertical-align:middle; border: none;'
								)) . __('Address point') ?>
						</a>
					</td>
					<?php endif; ?>
				</tr>
			</table>
                </th>
	</tr>
        <tr>
		<th><?php echo __('Name and surname') ?></th>
		<td><?php echo $ticket->member_id != NULL ? html::anchor("members/show/" . $ticket->member_id, $ticket->name) : $ticket->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street') ?></th>
		<td><?php echo $ticket->address_point->street->street ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street number') ?></th>
		<td><?php echo $ticket->address_point->street_number ?></td>
	</tr>
	<tr>
		<th><?php echo __('Quarter') ?></th>
		<td><?php echo $ticket->address_point->town->quarter ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo $ticket->address_point->town->town ?></td>
	</tr>
	<tr>
		<th><?php echo __('Zip code') ?></th>
		<td><?php echo $ticket->address_point->town->zip_code ?></td>
	</tr>
	<tr>
		<th><?php echo __('Country') ?></th>
		<td><?php echo $ticket->address_point->country->country_name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Phone') ?></th>
		<td><?php echo $ticket->phone ?></td>
	</tr>
	<tr>
		<th><?php echo __('Email') ?></th>
		<td><?php echo $ticket->email ?></td>
	</tr>
</table>

<br class="clear">
<br/>
<h3><?=__('Assigned technicians')?></h3>
<?= $assigned_technicians ?>

<br class="clear">
</br>
<h3><?= __('Comments and changes') ?></h3>
<?php echo html::anchor('ticket_system/add_comment/' . $ticket->id, __('Add comment'), array('class' => 'popup_link')) ?>
<br/><br/>
<?= $comments ?>
<br class="clear">
</br>

<?php if(Settings::get('works_enabled') && $this->acl_check_view('Works_Controller', 'work')) : ?>
<h3><?= __('Works') ?></h3>
<?php if(!count($ticket->job_reports)) : ?>
	<?php echo html::anchor('work_reports/add_ticket_work_report/' . $ticket->id, __('Add work report')) ?>
<?php else : ?>
	<?php echo html::anchor('work_reports/show/' . $ticket->job_reports[0]->id, __('Show work report')) ?>
<?php endif ?>
<?php if(count($ticket->job_reports) && $ticket->job_reports[0]->state == Job_report_Model::STATE_NEW) : ?>
| <?= html::anchor("ticket_system/change_ticket_state/$ticket->id", __("Add work"), array("class" => "popup_link")); ?>
<?php endif ?>
<br/><br/>
<?= $works ?>
</br>
<b><?= __("Total")?>:</b> <?= $works_sums['h'] ?> h | <?= $works_sums['km'] ?> Km | <?= callback::price_vat_field((object)$works_sums,"price") ?>
<br class="clear">
</br>
<?php endif ?>

<?php if(Settings::get('works_enabled') && $this->acl_check_view('Work_reports_Controller', 'material')) : ?>
<h3><?= __('Material') ?></h3>
<?php if(!count($ticket->job_reports)) : ?>
	<?php echo html::anchor('work_reports/add_ticket_work_report/' . $ticket->id, __('Add work report')) ?>
<?php else : ?>
	<?php echo html::anchor('work_reports/show/' . $ticket->job_reports[0]->id, __('Show work report')) ?>
	<?php if($ticket->job_reports[0]->state == Job_report_Model::STATE_NEW) : ?>
	| <?php echo html::anchor('work_reports/edit_ticket_work_report/' . $ticket->job_reports[0]->id, __('Edit work report')) ?>
	<?php endif ?>
<?php endif ?>
 | <?php echo html::anchor('work_reports/show_all_material', __('Manage all material')) ?>
</br></br>
<?= $material ?>
</br>
<b><?= __("Total")?>:</b> <?= callback::price_vat_field((object)$material_sum, "price") ?>
<br class="clear">
</br>
<?php endif ?>

<h3><?php echo __('Attachments')?></h3>
<?php
	if($count_attachments < 10)
	{
		echo html::anchor('ticket_system/add_attachment/' . $ticket->id, __('Add attachment'), array('class' => 'popup_link'));
		?><br/><br/><?php
	} 
	?>
<?php echo $attachments;?>
<br/><br/>

<h3><?php echo __('Reminders')?></h3>
<?= $reminders_grid ?>
