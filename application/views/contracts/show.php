<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br><br>

<table class="extended"  style="float:left; width:460px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $contract->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Member') ?></th>
		<td><?php echo html::anchor('members/show/'.$contract->member_id, $contract->member->name) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Number') ?></th>
		<td><?php echo $contract->number ?></td>
	</tr>
	<tr>
		<th><?php echo __('Signed') ?></th>
		<td><?php echo callback::contract_sign_field($contract, 'signed') ?></td>
	</tr>
	<tr>
		<th><?php echo __('OKU codes') ?></th>
		<td>
			<?php foreach($oku_codes as $oku) : ?>
				<b><?= $oku->name ?></b>:&nbsp;<?= html::anchor('members_fees/show/' . $oku->id, $oku->oku_code, ['class' => 'popup_link']) ?><br/>
			<?php endforeach ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Start date') ?></th>
		<td><?php echo $contract->start_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('Commitment termination date') ?></th>
		<td><?php echo $contract->end_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('End date') ?></th>
		<td><?php echo $contract->get_end_date() ?></td>
	</tr>
	<tr>
		<th><?php echo __('Duration') ?></th>
		<td><?php echo $contract->duration ?></td>
	</tr>
	<tr>
		<th><?php echo __('Automatically switch to indefinite period').' '.help::hint('auto_switch_to_indefinite') ?></th>
		<td><?php echo callback::boolean($contract, 'auto_switch_to_indefinite') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $contract->comment ?></td>
	</tr>
	<tr>
		<th><?php echo  __('Address point') . ' ' . help::hint("contract_address_point") ?></th>
		<th>
			<table style="float: right">
				<tr>
					<td style="border: none; padding: 0;">
						<a href="http://maps.google.com/maps?f=q&hl=<?php echo $lang ?>&geocode=&q=<?php echo $map_query ?>&z=18&t=h&ie=UTF8" target="_blank" style="float: right; text-decoration: none;">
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
						<a href="<?php echo url_lang::base() ?>address_points/show/<?php echo $contract->address_point->id ?>" style="float: right; text-decoration: none;" class="popup_link">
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
		<th><?php echo __('Street') ?></th>
		<td><?php echo  $address ?></td>
	</tr>
	<tr>
		<th><?php echo  __('Town') ?></th>
		<td><?php echo  $town ?></td>
	</tr>
	<tr>
		<th><?php echo  __('Country') ?></th>
		<td><?php echo  $country ?></td>
	</tr>
	<?php if (!empty($gps)): ?>
	<tr>
		<th><?php echo  __('GPS') ?></th>
		<td><?php echo  $gps ?></td>
	</tr>
	<?php endif ?>
</table>

<div class="clear"></div>


<?php if ($contract->type == Contract_Model::TYPE_CONTRACT): ?>
<br /><br />	
<h3><?php echo __('Amendments') ?></h3>
<?php echo $amendments_grid ?>
<?php endif; ?>

<?php if ($contract->type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT): ?>
<br /><br />
<h3><?php echo __('Changes') ?></h3>
<?php echo $changes_grid ?>
<?php endif; ?>

<br /><br />
<h3><?php echo __('Scans') ?></h3>
<?php echo $scans_grid ?>