<h2>
	<?php echo $headline ?>
</h2>
<?php echo $links ?>

<br />
<br />
<div class="clear">
<table class="extended" style="margin-right:10px; float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('User') ?></th>
		<td><?php echo html::anchor('users/show/' . $voip->user_id, 
									$voip->user->name . ' ' . $voip->user->surname) ?></td>
	</tr>
    <tr>
		<th><?php echo __('Phone number') ?></th>
		<td><?php echo $voip->name ?></td>
	</tr>
    <tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo ($ndetails['state'] == 'active') ? 
							'<b style="color:green;">' . __('Active') . '</b>' : 
							'<b style="color:red;">' . __('Inactive') . '</b>'; ?></td>
	</tr>
    <tr>
		<th><?php echo __('Payment method') ?></th>
		<td><?php echo __($ndetails['type']) ?></td>
	</tr>
    <tr>
		<th><?php echo __('Set up date') ?></th>
		<td><?php echo date::pretty($ndetails['valid_from']) ?></td>
	</tr>
<?php if (isset($ndetails['valid_to']) && $ndetails['valid_to'] != '0000-00-00'): ?>
	<tr>
		<th><?php echo __('Valid to') ?></th>
		<td><?php echo date::pretty($ndetails['valid_to']) ?></td>
	</tr>
<?php endif; ?>
<?php if (isset($ndetails['limit'])): ?>
	<tr>
		<th><?php echo __('Limit') ?></th>
		<td><?php echo $ndetails['limit'] ?></td>
	</tr>
<?php endif; ?>
<?php if (isset($ndetails['limit_int'])): ?>
	<tr>
		<th><?php echo __('Limit') . ' - ' . __('abroad') ?></th>
		<td><?php echo date::pretty($ndetails['limit_int']) ?></td>
	</tr>
<?php endif; ?>
	<tr>
		<th colspan="2"><?php echo __('Login data').'&nbsp;'.help::hint("voip_login_data") ?></th>
	</tr>
    <tr>
		<th><?php echo __('username') ?></th>
		<td><?php echo $voip->name ?></td>
	</tr>
    <tr>
		<th><?php echo __('password') ?></th>
		<td>
			<span id="voip_password_span"><?php echo $ndetails['password'] ?></span>
			<span id="fake_voip_password_span" class="dispNone">***********</span>
			<div style="float: right; text-align: right;">
				<a id="show_voip_password_link" class="dispNone" href="#"><?php echo __('Show') ?></a>
				<?php echo html::anchor('voip/change_password/' . $voip->id,
										__('Change')) ?>
			</div>
			<div class="clear"></div>
		</td>
	</tr>
    <tr>
		<th><?php echo __('Protocol') ?></th>
		<td><?php echo $ndetails['protocol'] ?></td>
	</tr>
<?php if (isset($ndetails['codec'])): ?>
	<tr>
		<th><?php echo __('Codec') ?></th>
		<td><?php echo $ndetails['codec'] ?></td>
	</tr>
<?php endif; ?>
    <tr>
		<th><?php echo __('Proxy server') ?></th>
		<td><?php echo $ndetails['sip_server'] ?></td>
	</tr>
<?php if (isset($ndetails['clip_data'])): ?>
    <tr>
		<th><?php echo __('CLIP data') ?></th>
		<td><?php echo $ndetails['clip_data'] ?></td>
	</tr>
<?php endif; ?>
</table>

<table class="extended" cellspacing="0" style="width:360px;">
    <tr>
		<th colspan="2"><?php echo __('Phone registration status').'&nbsp;'.help::hint('voip_status') ?></th>
    </tr>
    <tr>
		<th><?php echo __('Status') ?></th>
		<td><?php echo ($ndetails['status'] == 'ok') ? 
							'<b style="color:green;">' . __('Registered') . '</b>' : 
							'<b style="color:red;">' . __('Not registered') . '</b>'; ?></td>
    </tr>
<?php if (isset($ndetails['ip_address'])): ?>
    <tr>
		<th><?php echo __('IP address') ?></th>
		<td><?php echo $ndetails['ip_address'] ?></td>
    </tr>	
<?php endif; ?>
<?php if (isset($ndetails['port'])): ?>
    <tr>
		<th><?php echo __('Port') ?></th>
		<td><?php echo $ndetails['port'] ?></td>
    </tr>	
<?php endif; ?>
<?php if (isset($ndetails['ping'])): ?>
    <tr>
		<th><?php echo __('Ping') ?></th>
		<td><?php echo !empty($ndetails['ping']) ? 
						'<span style="color:green;">' . $ndetails['ping'] . '&nbsp;ms</span>' :
						'<span style="color:red;">---</span>' ?></td>
    </tr>	
<?php endif; ?>
<?php if (isset($ndetails['regseconds'])): ?>
    <tr>
		<th><?php echo __('Expiry time of registration') ?></th>
		<td><?php echo ($ndetails['regseconds'] - time() < 0 ) ? '0' : $ndetails['regseconds'] - time() . ' s' ?></td>
    </tr>
<?php endif; ?>
</table>
<br />
<table class="extended" style="width:360px;">
    <tr>
		<th colspan="2">
			<?php echo __('Voicemail data') ?>
			<div style="float: right; text-align: right;">
				<?php echo html::anchor('voip/edit_voicemail/' . $voip->id,
										__('Change')) ?>
			</div>
		</th>
    </tr>
    <tr>
		<th><?php echo __('Status') ?></th>
		<td><?php echo ($ndetails['voicemail_status'] == 1) ? 
						'<b style="color:green;">' . __('Active') . '</b>' : 
						'<b style="color:red;">' . __('Inactive') . '</b>'; ?></td>
    </tr>
    <tr>
		<th><?php echo __('Email') ?></th>
		<td><?php echo $ndetails['voicemail_email'] ?></td>
    </tr>
<?php if (isset($ndetails['voicemail_pwd'])): ?>
	<tr>
		<th><?php echo __('Password') ?></th>
		<td><?php echo $ndetails['voicemail_pwd'] ?></td>
    </tr>
<?php endif; ?>
</table>
<br />
<?php if (Voip_Factory::has_voice_forwarding(Voip_sip_Model::get_providers_name($voip->provider))): ?>
	<table class="extended" style="width:360px;">
		<tr>
			<th colspan="2"><?php echo __('Voice forwarding') ?>
				<div style="float: right; text-align: right;">
					<?php echo html::anchor('voip/change_voice_forwarding/' . $voip->id,
											__('Change')) ?>
				</div>
			</th>
		</tr>
		<tr>
			<th><?php echo __('Permanent') ?></th>
			<td><?php	 switch ($ndetails['voice_fwd_ext']['type_permanent']) {
							case Voip_sip_Model::FWD_OFF:
								echo '<span style="color:red;">' . __('Disabled') . '</span>';
								break;
							case Voip_sip_Model::FWD_VOICEMAIL:
								echo '<span style="color:green;">' . __('Voicemail') . '</span>';
								break;
							case Voip_sip_Model::FWD_PHONE_NUMBER:
								echo '<span style="color:green;">' . phone::get_phone_number($ndetails['voice_fwd_ext']['num_permanent']). '</span>';
								break;
						} ?>
			</td>
		</tr>
		<tr>
			<th><?php echo __('Unreachable') ?></th>
			<td><?php	 switch ($ndetails['voice_fwd_ext']['type_unreachable']) {
							case Voip_sip_Model::FWD_OFF:
								echo '<span style="color:red;">' . __('Disabled') . '</span>';
								break;
							case Voip_sip_Model::FWD_VOICEMAIL:
								echo '<span style="color:green;">' . __('Voicemail') . '</span>';
								break;
							case Voip_sip_Model::FWD_PHONE_NUMBER:
								echo '<span style="color:green;">' . phone::get_phone_number($ndetails['voice_fwd_ext']['num_unreachable']). '</span>';
								break;
						} ?>
			</td>
		</tr>
	<?php if ($ndetails['voice_fwd_ext']['type_unreachable'] != Voip_sip_Model::FWD_OFF): ?>
		<tr>
			<th><?php echo __('Delay') ?></th>
			<td><?php echo $ndetails['voice_fwd_ext']['delay'] . '&nbsp;s' ?></td>
		</tr>
	<?php endif; ?>
		<tr>
			<th><?php echo __('Busy') ?></th>
			<td><?php	 switch ($ndetails['voice_fwd_ext']['type_busy']) {
							case Voip_sip_Model::FWD_OFF:
								echo '<span style="color:red;">' . __('Disabled') . '</span>';
								break;
							case Voip_sip_Model::FWD_VOICEMAIL:
								echo '<span style="color:green;">' . __('Voicemail') . '</span>';
								break;
							case Voip_sip_Model::FWD_PHONE_NUMBER:
								echo '<span style="color:green;">' . phone::get_phone_number($ndetails['voice_fwd_ext']['num_busy']). '</span>';
								break;
						} ?>
			</td>
		</tr>
	</table>
<?php endif; ?>
</div>