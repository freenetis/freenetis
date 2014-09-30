<h2>
	<?php echo $headline ?>
</h2>
<?php echo $links; 
?>

<br />
<br />
<div class="clear">
<table class="extended" style="margin-right:10px; float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
    <tr>
		<th><?php echo __('Member') ?></th>
		<td><?php	if ($this->acl_check_view('Members_Controller', 'members'))
						echo html::anchor('members/show/' . $member->id, $member->name);
					else
						echo $member->name;
		?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $account['name'] ?></td>
	</tr>
	<tr>
		<th><?php echo __('Street') ?></th>
		<td><?php echo $account['street'] ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo $account['town'] ?></td>
	</tr>
	<tr>
		<th><?php echo __('Zip code') ?></th>
		<td><?php echo $account['zip_code'] ?></td>
	</tr>
<?php if(!empty($account['email'])): ?>
	<tr>
		<th><?php echo __('Email') ?></th>
		<td><?php echo $account['email'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['phone'])): ?>
	<tr>
		<th><?php echo __('Phone number') ?></th>
		<td><?php echo $account['phone'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['organization_identifier'])): ?>
	<tr>
		<th><?php echo __('Organization identifier') ?></th>
		<td><?php echo $account['organization_identifier'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['vat_organization_identifier'])): ?>
	<tr>
		<th><?php echo __('Vat organization identifier') ?></th>
		<td><?php echo $account['vat_organization_identifier'] ?></td>
	</tr>
<?php	endif; ?>
</table>
	
<table class="extended" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Details') ?></th>
	</tr>
<?php if(!empty($account['state'])): ?>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo ($account['state'] == 'active') ? 
							'<span style="color:green">' . __('Active') . '</span>' :
							'<span style="color:red">' . __('Inactive') . '</span>'; ?></td>
	</tr>
<?php	endif; ?>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo __($account['type']) ?></td>
	</tr>
<?php if(!empty($account['note'])): ?>
	<tr>
		<th><?php echo __('Note') ?></th>
		<td><?php echo $account['note'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['valid_from'])): ?>
	<tr>
		<th><?php echo __('Valid from') ?></th>
		<td><?php echo $account['valid_from'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['valid_to']) && $account['valid_to'] != '0000-00-00'): ?>
	<tr>
		<th><?php echo __('Valid to') ?></th>
		<td><?php echo $account['valid_to'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['passwd'])): ?>
	<tr>
		<th><?php echo __('Password') ?></th>
		<td><?php echo $account['passwd'] ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['balance'])): ?>
	<tr>
		<th><?php echo __('Balance') ?></th>
		<td><?php echo $account['balance'] . '&nbsp' . 
						(empty($account['currency'])) ? 
							Settings::get('currency') : 
							$account['currency']; ?></td>
	</tr>
<?php	endif; ?>
<?php if(!empty($account['limit'])): ?>
	<tr>
		<th><?php echo __('Limit') ?></th>
		<td><?php echo $account['limit'] . '&nbsp' . 
						(empty($account['currency'])) ? 
							Settings::get('currency') : 
							$account['currency']; ?></td>
	</tr>
<?php	endif; ?>
</table>
</div>
<div class="clear"></div>
</br>
<h3><?php echo __('Phone numbers') ?></h3>
<?php echo $grid ?>