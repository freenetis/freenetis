<style>
	.contact-item{
		text-align: center;
		padding-bottom: 0 !important
	}
</style>
<h2><?php echo __('Address point detail') . ' ' . $address_point->name ?></h2><br />

<?php
if ($gps == '' && $this->acl_check_edit('Address_points_Controller', 'address_point'))
	echo html::anchor('address_points/edit/' . $address_point->id, __('Fill in GPS'));
else
	echo html::anchor('address_points/edit/' . $address_point->id, __('Edit'), array('title' => __('Edit'), 'class' => 'popup_link'));

?>
<br /><br />

<div style="display: grid; grid-column-gap: 50px; grid-template-columns: 1fr 2fr; margin-bottom: 2em">

<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $address_point->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Country') ?></th>
		<td><?php echo $address_point->country->country_name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo html::anchor('towns/show/' . $address_point->town->id, $address_point->town->town) ?></td>
	</tr>
	<?php if ($address_point->town->quarter != ''): ?>
		<tr>
			<th><?php echo __('Quarter') ?></th>
			<td><?php echo html::anchor('towns/show/' . $address_point->town->id, $address_point->town->quarter) ?></td>
		</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('ZIP code') ?></th>
		<td><?php echo html::anchor('towns/show/' . $address_point->town->id, $address_point->town->zip_code) ?></td>
	</tr>
	<?php if (!empty($address_point->street->id)): ?>
		<tr>
			<th><?php echo __('Street') ?></th>
			<td><?php echo html::anchor('streets/show/' . $address_point->street->id, $address_point->street->street) ?></td>
		</tr>
	<?php endif; ?>
	<?php if (!empty($address_point->street_number)): ?>
		<tr>
			<th><?php echo __('Street number') ?></th>
			<td><?php echo $address_point->street_number ?></td>
		</tr>
	<?php endif; ?>
	<?php if (!empty($gps)): ?>
		<tr>
			<th><?php echo __('GPS') ?></th>
			<td><?php echo $gps ?></td>
		</tr>
	<?php endif ?>
</table>

<?php if (!empty($gps)): ?>
	<div id="ap_gmap" style="min-height: 400px" data-gpsx="<?php echo $gpsx ?>" data-gpsy="<?php echo $gpsy ?>"></div>
<?php endif; ?>

</div>

<h3><?php echo __('Members on this address') ?></h3>
<?php echo $members_grid ?>
<br /><br />

<h3> <?php echo __('Contacts')?> </h3>
<p> <?php echo __('Total items')?>: <?php echo count($contacts);?></p>
<?php 
echo html::anchor('address_points_contacts/add/' . $address_point->id, __('Add contact'), array('title' => __('Add contact'), 'class' => 'popup_link')) . "<br /><br />";
?>
<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Contact information') ?></th>
		<?php if(count($contacts) != 0) echo '<th></th>' ?>
	</tr>
	<?php
	if(count($contacts) == 0)
	{?>
	<tr>
		<td>
			<?php 
				echo __('there are no items yet');
			?>
		</td>
	</tr>
	<?php }?>
	<?php foreach ($contacts as $i => $contact):?>
	<tr>
		<?php if ($contact->type == Contact_Model::TYPE_PHONE): ?>
		<th><table class="picturebox"><tr>
		<td><?php echo  __('Phone') ?></td>
		<td>
	        <?php
			if (Settings::get('sms_enabled') && $this->acl_check_new('Sms_Controller', 'sms') && valid::phone($contact->value))
			{
				echo html::anchor('sms/send/'.$contact->value, html::image(array('src' => 'media/images/icons/send_sms.png', 'alt' => __('Send SMS'), 'title' => __('Send SMS'))), array('title' => __('Send SMS')));
			}
	        ?>
		</td></tr></table></th>
		<td><?php echo  $contact->value;
				callback::contact_comment_ap($address_point ,$contact);?></td>
		<td class="contact-item"> 
			<?php
			echo html::anchor('address_points_contacts/delete/'.$address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/delete.png', 
										'alt' => __('Delete'), 
										'title' => __('Delete'))), 
								array(	'title' => __('Delete'), 
										'class' => 'delete_link action_field_icon'));
			echo html::anchor('address_points_contacts/edit/'. $address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/edit.png', 
										'alt' => __('Edit'), 'title' => __('Edit'))), 
								array(	'title' => __('Edit'), 
										'class' => 'popup_link action_field_icon'));							
			?>
		</td>
		<?php elseif ($contact->type == Contact_Model::TYPE_EMAIL): ?>
		<th>
    		<table class="picturebox">
    			<tr>
        			<td><?php echo  __('E-mail') ?></td>
        			<td>
						<?php 
							echo html::anchor('email/send/' . $address_point->id . '/' . $contact->id,
									html::image(
										array(	
											'src'	=> 'media/images/icons/write_email.png',
											'alt'	=> __('Write email'),
											'title'	=> __('Write email')),
										array(
											'title' => __('Write email'),
											'class' => 'popup_link action_field_icon'
										)	
									));
						?>
					</td>
				</tr>
			</table>
		</th>
		<td><?php if ($contact->verify == 1): ?>
				<span class="more" title="<?php echo __('Contact verified')?>"><?php echo $contact->value ?></span>
			<?php else: ?>
				<span class="more notverified" title="<?php echo __('Contact not verified')?>"><?php echo $contact->value ?></span>
				<?php echo html::anchor('contacts/verify/'.$contact->id, html::image(array('src' => 'media/images/icons/grid_action/approve.png'), array('alt' => __('Verify contact'), 'title' => __('Verify contact'))), array('title' => __('Verify contact'), 'class' => 'popup_link action_field_icon')); ?>
			<?php endif;?>
				<?php 
					callback::contact_comment_ap($address_point, $contact);
				?>
		</td>
		<td class="contact-item"> 
			<?php
			echo html::anchor('address_points_contacts/delete/'.$address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/delete.png', 
										'alt' => __('Delete'), 
										'title' => __('Delete'))), 
								array(	'title' => __('Delete'), 
										'class' => 'delete_link action_field_icon'));
			echo html::anchor('address_points_contacts/edit/'. $address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/edit.png', 
										'alt' => __('Edit'), 'title' => __('Edit'))), 
								array(	'title' => __('Edit'), 
										'class' => 'popup_link action_field_icon'));							
			?>
		</td>
		<?php else: ?>
		<th><?php echo  $contact->type_name ?></th>
		<td><?php echo  $contact->value;
				callback::contact_comment_ap($address_point, $contact);?></td>
		<td class="contact-item"> 
			<?php
			echo html::anchor('address_points_contacts/delete/'.$address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/delete.png', 
										'alt' => __('Delete'), 
										'title' => __('Delete'))), 
								array(	'title' => __('Delete'), 
										'class' => 'delete_link action_field_icon'));
			echo html::anchor('address_points_contacts/edit/'. $address_point->id . '/' . $contact->id, 
					html::image(array(	'src' => 'media/images/icons/grid_action/edit.png', 
										'alt' => __('Edit'), 'title' => __('Edit'))), 
								array(	'title' => __('Edit'), 
										'class' => 'popup_link action_field_icon'));							
			?>
		</td>
		<?php endif; ?>
	</tr>
	<?php endforeach; ?>
	<?php if ($this->acl_check_view('Users_Controller', 'additional_contacts') || ($member->id == $this->session->get('user_id') && $this->acl_check_view('Users_Controller', 'additional_contacts', $member->id))) { ?>
	<?php }	?>
</table>
<br class = "clear" />
<br/>



<h3><?php echo __('Devices on this address') ?></h3>
<?php echo $devices_grid ?>

<div class="clear"></div>