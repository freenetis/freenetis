<?php
defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */
?>
<STYLE type="text/css">

</STYLE>

<h2><?php echo __('Address point detail') . ' ' . $address_point->name ?></h2><br />

<?php
$links = array();
if ($this->acl_check_edit('Address_points_Controller', 'address_point'))
{
	if ($gps == '')
		$links[] = html::anchor('address_points/edit/' . $address_point->id, __('Fill in GPS'));
	else
		$links[] = html::anchor('address_points/edit/' . $address_point->id, __('Edit'), array('title' => __('Edit'), 'class' => 'popup_link'));
}

if ($this->acl_check_delete('Address_points_Controller', 'address_point'))
{
	$links[] = html::anchor('address_points/delete/' . $address_point->id, __('Delete'), array('class' => 'delete_link'));
}

echo implode(' | ', $links);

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

<?php if ($show_keys_grid): ?>
<h3><?php echo __('Keys for this address point') ?></h3>
<?php echo $keys_grid ?>
<br /><br />
<?php endif ?>

<h3> <?php echo __('Contacts')?> </h3>
<?php 
echo html::anchor('address_points_contacts/add/' . $address_point->id, __('Add contact'), array('title' => __('Add contact'), 'class' => 'popup_link')) . "<br /><br />";
?> 
<?php echo $contacts_grid ?>

<br class = "clear" />
<br/>

<h3><?php echo __('Devices on this address') ?></h3>
<?php echo $devices_grid ?>

<br /><br />

<?php if($show_ticket_grid) : ?>

<h3><?php echo __('Recent tickets on that address point')?></h3>
<?= $ticket_grid ?>

<br class="clear" />
<br />
<?php endif ?>

<h3><?php echo __('Device photos on this address') ?></h3>
<?php
if (File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS))
{
		?>
		<?php echo html::anchor('address_points/add_photo/' . $address_point->id, __('Add photo'), array('title' => __('Add photo'), 'class' => 'popup_link')); ?>
		<br />	
<?php } ?>
<br />

<div class="table">
	<div class="table-header">
<?= __('photos') ?>
	</div>
	<div id='photo_table' class="table-content">
		<?php
		if(empty($photos)){
			echo __('there are no items yet');
		}
		?>
		<?php foreach ($photos as $photo) : ?>
				<?php
				if (File_categories_Controller::file_cat_acl_check_view(File_category_Model::T_IMAGE_THUMBNAILS) || Files_Controller::file_acl_check_view($photo->id))
				{
						?>
						<div class="table-image" id='<?= $photo->id ?> ' data-src="<?php echo url_lang::base() ?>files/get/<?php echo $photo->id ?>">
							<img class="modal-picture" style="width: 120px;" src="<?php echo url_lang::base() ?>files/get/<?php echo $photo->thumbnail_id ?>" alt="
							<?php 
							if($photo->comment != "") 
							{
								echo $photo->comment;
							}
							else 
							{
								echo $photo->name;
							}?>">		
							<?php
							if (File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS) || Files_Controller::file_acl_check_edit($photo->id))
							{
									?>
									<a href="<?= '/address_points/delete_photo/' . $photo->id . '/' . $photo->thumbnail_id ?>" class="delete_link">	
										<img class="delete-button" src="/media/images/icons/delete.png">
									</a>
							<?php }
							if (File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS) || Files_Controller::file_acl_check_edit($photo->id))
							{
									?>
									<a href="<?= '/address_points/edit_photo/' . $photo->id . '/' . $photo->thumbnail_id . '/' . $address_point->id ?>">	
										<img class="edit-button popup_link" src="/media/images/icons/gtk_edit.png">
									</a>
						<?php } ?>
						</div>
				<?php } ?>
<?php endforeach ?>
	</div>
	<div id="modal-galery" class="galery">
		<div class="arrows">
			<div class="modal-left-arrow"></div>
			<div id="left">
				<img class="rotate-left" src="/media/images/icons/rotate.png" >
			</div>
			<div id="right">
				<img class="rotate-right" src="/media/images/icons/rotate.png">
			</div>
			<div class="modal-right-arrow"></div>
		</div>
		<span class="modal-close">&times;</span>
		<img id="modal-picture" class="rotate0">
		<img id='loader' src='/media/images/icons/animations/ajax-loader-big.gif'>
		<div id="modal-picture-caption" ></div>
	</div>
</div>
<div class="clear"></div>
