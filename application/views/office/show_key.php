<h2><?php echo $headline ?></h2>
<?php echo html::anchor('office/edit_key/' . $key->id, __('Edit key')) . ' | ' ?>

<?php if(!$is_borrowed) : ?>
	<?= "\t" . html::anchor('office/borrow_key/' . $key->id, __('Borrow key'), array('class' => 'popup_link'))?>
<?php else : ?>
	<?= "\t" . html::anchor('office/return_key/' . $key->id, __('Return key'), array('class' => 'popup_link'))?>
 <?php endif ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px; margin-right: 10px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Availability') ?></th>
        <td><?= $is_borrowed ? '<span style="color: red;">' . __('Borrowed') . '</span>' : 
                '<span style="color: green;">' . __('Available') . '</span>' ?></td>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $key->id ?></td>
	</tr>
    <tr>
		<th><?php echo __('Name') ?></th>
        <td><?php echo $key->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Key number') ?></th>
        <td><?php echo $key->key_number ?></td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
        <td><?php echo $key->note ?></td>
    </tr>
    <tr>
		<th><?php echo __('Date added') ?></th>
        <td><?php echo date('H:i d.m.Y', strtotime($key->datetime)) ?></td>
    </tr>
    <tr>
        <th><?php echo __('Added by') ?></th>
        <td><?php echo $key->user->name . ' ' . $key->user->surname ?></td>
    </tr>

</table>

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th><?php echo  __('Address') ?></th>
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
						<a href="<?php echo url_lang::base() ?>address_points/show/<?php echo $key->address_point->id ?>" style="float: right; text-decoration: none;" class="popup_link">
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
	<tr>
		<th><?php echo __('Street') ?></th>
		<td><?php echo $key->address_point->street->street ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street number') ?></th>
		<td><?php echo $key->address_point->street_number ?></td>
	</tr>
	<tr>
		<th><?php echo __('Quarter') ?></th>
		<td><?php echo $key->address_point->town->quarter ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo $key->address_point->town->town ?></td>
	</tr>
	<tr>
		<th><?php echo __('Zip code') ?></th>
		<td><?php echo $key->address_point->town->zip_code ?></td>
	</tr>
	<tr>
		<th><?php echo __('Country') ?></th>
		<td><?php echo $key->address_point->country->country_name ?></td>
	</tr>
</table>

<br class="clear">
</br>
<h3><?= __('Borrowings') ?></h3>
<?php if(!$is_borrowed) : ?>
	<?= html::anchor('office/borrow_key/' . $key->id, __('Borrow key'), array('class' => 'popup_link'))?>
<?php else : ?>
	<?= html::anchor('office/return_key/' . $key->id, __('Return key'), array('class' => 'popup_link'))?>
 <?php endif ?>
<br/><br/>
<?= $borrowings ?>


<br class="clear">