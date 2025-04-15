<h2><?php echo __('Town detail') ?></h2><br />
<?php

$links = array();

if ($this->acl_check_edit('Address_points_Controller', 'town'))
	$links[] = html::anchor('towns/edit/' . $town->id, __('Edit'));
	
if ($this->acl_check_delete('Address_points_Controller', 'town'))
	$links[] = html::anchor('towns/delete/' . $town->id, __('Delete'), array('class' => 'delete_link'));
	
$links[] = html::anchor('towns/map/' . $town->id, __('Map'), array('target' => '_blank'));
	
echo implode(' | ', $links);
?>
<br /><br />
<table class="extended" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $town->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Town') ?></th>
		<td><?php echo $town->town ?></td>
	</tr>
	<?php if ($town->quarter != ''): ?>
		<tr>
			<th><?php echo __('Quarter') ?></th>
			<td><?php echo $town->quarter ?></td>
		</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('ZIP code') ?></th>
		<td><?php echo $town->zip_code ?></td>
	</tr>
	<tr>
		<th><?php echo __('post office') ?></th>
		<td><?php echo $town->post_office ?></td>
	</tr>
	<tr>
		<th><?php echo __('Count of address points') ?></th>
		<td><?php echo $count_address_points ?></td>
	</tr>
</table>

<br />
<br />

<h3><?php echo __('Streets') ?></h3>
<br />
<?php echo $grid_streets ?>
