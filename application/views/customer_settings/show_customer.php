<h2><?php echo $headline ?></h2>

<br/>
<?= isset($links) ? implode(' | ', $links) . "<br/><br/>" : '' ?>
<table class="extended" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID')?></th>
		<td><?php echo $customer->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name')?></th>
		<td><?php echo $customer->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Username')?></th>
		<td><?php echo $customer->username ?></td>
	</tr>
	<tr>
		<th><?php echo __('Email')?></th>
		<td><?php echo $customer->email ?></td>
	</tr>
	<tr>
		<th><?php echo __('Phone')?></th>
		<td><?php echo $customer->phone ?></td>
	</tr>
	<tr>
		<th><?php echo __('Member')?></th>
		<td><?php echo html::anchor(url::base() . 'members/show/' . $customer->member_id, $customer->member->name) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Allowed')?></th>
		<td><?php echo callback::enabled_field($customer, 'enabled') ?></td>
	</tr>
</table>
<br class="clear" /><br /><br />

<h3><?php echo __('Requests')?></h3>
<br />
<?= $requests ?>