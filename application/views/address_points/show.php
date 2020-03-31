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
