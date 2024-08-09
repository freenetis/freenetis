<h2><?php echo $headline ?></h2>
<br />

<div style="display: grid; grid-column-gap: 50px; grid-template-columns: 400px auto;">

<table class="extended" cellspacing="0" style="word-wrap: break-word;">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $dhcp_lease->id ?></td>
	</tr>
    <tr>
		<th><?php echo __('IP address') ?></th>
		<td><?php echo $dhcp_lease->ip_address ?></td>
	</tr>
    <?php if ($subnet): ?>
    <tr>
		<th><?php echo __('Subnet') ?></th>
		<td><?php echo html::anchor(
            'subnets/show/' . $subnet->id,
            $subnet->name
        ) ?></td>
	</tr>
    <?php endif ?>
    <tr>
		<th><?php echo __('MAC address') ?></th>
		<td><?php echo $dhcp_lease->mac_address ?></td>
	</tr>
    <tr>
		<th><?php echo __('Start') ?></th>
		<td><?php echo $dhcp_lease->start ?></td>
	</tr>
    <tr>
		<th><?php echo __('End') ?></th>
		<td><?php echo $dhcp_lease->end ?></td>
	</tr>
	<tr>
        <th><?php echo __('Requests count') ?></th>
        <td><?php echo $dhcp_lease->count ?></td>
        </tr>
    <?php if ($member): ?>
    <tr>
		<th><?php echo __('Member') ?></th>
		<td><?php echo html::anchor(
            'members/show/' . $member->id,
            $member->name
        ) ?></td>
	</tr>
    <?php endif ?>
    <?php if ($device): ?>
    <tr>
		<th><?php echo __('Device') ?></th>
		<td><?php echo html::anchor(
            'devices/show/' . $device->id,
            $device->name
        ) ?></td>
	</tr>
    <?php endif ?>
    <?php if ($dhcp_lease->hostname != ''): ?>
    <tr>
		<th><?php echo __('Hostname') ?></th>
		<td><?php echo $dhcp_lease->hostname ?></td>
	</tr>
    <?php endif ?>
    <tr>
		<th><?php echo __('DHCP server') ?></th>
		<td><?php echo html::anchor(
            'devices/show/' . $dhcp_lease->device_id,
            $dhcp_lease->device->name
        ) ?></td>
	</tr>
</table>