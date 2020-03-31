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
	.contact-item{
		text-align: center;
		padding-bottom: 0 !important
	}
	.table-header{
		background: #F1F1F1 url(/media/images/layout/bg-gray.gif) top left repeat-x; 
		color: #990000; 
		padding: 10px; 
		border: 1px #CCCCCC solid; 
		font-weight: bold;
	}

	.table-content{
		display: flex; 
		flex-direction: row; 
		justify-content: flex-start; 
		flex-wrap: wrap; 
		border: 1px #CCCCCC solid;
	}

	.table-image{
		margin: 12px; 
		padding: 12px; 
		border: 1px #CCCCCC solid; 
		display: flex; 
		flex-direction: column; 
		justify-content: center;
		position: relative;
	}

	.delete-button{
		position: absolute;
		top: 2px;
		right: 2px;
	}
	.edit-button{
		position: absolute;
		top: 2px;
		right: 16px;
	}

	/*Modal with picture*/
	.modal-picture {
		cursor: pointer;
		transition: 0.2s;
	}

	.modal-picture:hover {
		opacity: 0.6;
	}

	.galery{
		display: none; /* Hidden by default */
		position: fixed; /* Stay in place */
		z-index: 1000; /* Sit on top */
		padding-top: 100px; /* Location of the box */
		left: 0;
		top: 0;
		width: 100%; /* Full width */
		height: 100%; /* Full height */
		overflow: auto; /* Enable scroll if needed */
		background-color: rgb(0,0,0); /* Fallback color */
		background-color: rgba(0,0,0,0.9); /* Black w/ opacity */
	}

	.modal-close {
		-webkit-border-radius: 100px;
		-webkit-background-clip: padding-box;
		-moz-border-radius: 100px;
		-moz-background-clip: padding;
		border-radius: 100px;
		background-clip: padding-box;
		cursor: pointer;
		height: 21px;
		width: 21px;
		position: absolute;
		top: 10px;
		right: 10px;
		font-size: 17px;
		text-align: center;
		line-height: 19px;
		background: #cccccc;
	}

	.modal-picture-content {
		margin: auto;
		display: block;
		width: auto;
		height: auto;
		max-width: 90%;
		max-height: 80%;
		object-fit: contain;
		background-color: #fff;
		min-height: 40%;
		position: relative;
	}

	#modal-picture-caption {
		margin: auto;
		width: 70%;
		text-align: center;
		color: #ccc;
		padding: 10px 0;
		height: 150px;
		font-size: 20px;
		font-weight: bold;
		transition: 0.3s;
		word-spacing: 2px;
		line-height: initial;
	}

	.modal-picture-content, #modal-picture-caption, .modal-left-arrow { 
		animation-name: zoom;
		animation-duration: 0.6s;
	}

	@keyframes zoom {
		from {transform:scale(0)} 
		to {transform:scale(1)}
	}

	@keyframes arrowrotateleft {
		from {transform: rotate(90deg)}
		to {transform: rotate(135deg)}
	}
	@keyframes arrowrotateright {
		from {transform: rotate(0)}
		to {transform: rotate(-45deg)}
	}

	.arrows{
		display: flex;
		position: absolute;
		left: 25%;
		z-index: inherit;
		top: 3%;
		width: 50%;
	}

	.modal-left-arrow {
		cursor: pointer;
		border-right: 10px solid; 
		border-bottom: 10px solid;
		height: 30px;
		width: 30px;
		transform: rotate(135deg);
		margin: auto;
		animation-name: arrowrotateleft;
		animation-duration: 0.6s;
	}

	.modal-right-arrow {
		cursor: pointer;
		border-right: 10px solid; 
		border-bottom: 10px solid;
		height: 30px;
		width: 30px;
		transform: rotate(-45deg);
		right: 150px;
		margin: auto;
		animation-name: arrowrotateright;
		animation-duration: 0.6s;
	}
</STYLE>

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
		<th><?php echo  $contact_types[$i] ?></th>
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
							<img class="modal-picture" style="width: 120px;" src="<?php echo url_lang::base() ?>files/get/<?php echo $photo->thumbnail_id ?>" alt="<?= empty($photo->comment) ? $photo->name : $photo->comment ?>">		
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
			<div class="modal-right-arrow"></div>
		</div>
		<span class="modal-close">&times;</span>
		<img id="modal-picture" class="modal-picture-content">
		<div id="modal-picture-caption" ></div>
	</div>
</div>
<div class="clear"></div>

<SCRIPT>
		var modal = document.getElementById("modal-galery");
		var modal_picture = document.getElementById("modal-picture");
		var modal_caption = document.getElementById("modal-picture-caption");
		var current_element;
		
		$(document).keydown(function (e)
		{
				if (e.keyCode === 27)
				{
						$(".modal-close").click();
				}
				if (e.keyCode === 39)
				{
						$(".modal-right-arrow").click();
				}
				if (e.keyCode === 37)
				{
						$(".modal-left-arrow").click();
				}
		});

		$(".modal-picture-content").click(function ()
		{
				$(".modal-close").click();
		});

		$(".modal-picture").click(function ()
		{
				if (detectmob())
				{
						lowScreenWidth();
				}
				
				var picture_src = $(this).parent().attr('data-src');
				
				modal.style.display = "block";
				modal_picture.src = picture_src;
				modal_caption.innerHTML = this.alt;
				current_element = this.parentElement;
		});

		$(".modal-close").click(function ()
		{
				modal.style.display = "none";
		});

		$(".modal-right-arrow").click(function ()
		{
				if (current_element.nextElementSibling === null)
				{
						var picture_src = current_element.parentElement.firstElementChild.getAttribute('data-src');
						modal_picture.src = picture_src;
						modal_caption.innerHTML = current_element.parentElement.firstElementChild.children[0].alt;
						current_element = current_element.parentElement.firstElementChild;
				}
				else
				{
						var picture_src = current_element.nextElementSibling.getAttribute('data-src');
						modal_picture.src = picture_src;
						modal_caption.innerHTML = current_element.nextElementSibling.children[0].alt;
						current_element = current_element.nextElementSibling;
				}
		});
		$(".modal-left-arrow").click(function ()
		{
				if (current_element.previousElementSibling === null)
				{
						var picture_src = current_element.parentElement.lastElementChild.getAttribute('data-src');
						modal_picture.src = picture_src;
						modal_caption.innerHTML = current_element.parentElement.lastElementChild.children[0].alt;
						current_element = current_element.parentElement.lastElementChild;
				}
				else
				{
						var picture_src = current_element.previousElementSibling.getAttribute('data-src');
						modal_picture.src = picture_src;
						modal_caption.innerHTML = current_element.previousElementSibling.children[0].alt;
						current_element = current_element.previousElementSibling;
				}
		});

		function detectmob()
		{
				if (navigator.userAgent.match(/Android/i)
						|| navigator.userAgent.match(/webOS/i)
						|| navigator.userAgent.match(/iPhone/i)
						|| navigator.userAgent.match(/iPad/i)
						|| navigator.userAgent.match(/iPod/i)
						|| navigator.userAgent.match(/BlackBerry/i)
						|| navigator.userAgent.match(/Windows Phone/i)
						)
				{
						return true;
				}
				else
				{
						return false;
				}
		}

		function lowScreenWidth()
		{
				modal_caption.style.fontSize = '8px';
		}
</SCRIPT>