<h2><?php echo $headline ?></h2>

<?php echo implode(' | ', $links) ?>

<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $cto_connection_type->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo $cto_connection_type->enabled ? __('Active') : __('Inactive') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $cto_connection_type->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Short name') ?></th>
		<td><?php echo $cto_connection_type->short_name ?></td>
	</tr>
	<tr>
		<th><?php echo __('ADM flag') ?></th>
		<td><?php echo $cto_connection_type->adm_flag ?></td>
	</tr>
	<tr>
		<th><?php echo __('VHCN') ?></th>
		<td><?php echo callback::boolean($cto_connection_type, 'vhcn') ?></td>
	</tr>
	<tr>
		<th><?php echo __('DOCSIS') ?></th>
		<td><?php echo callback::boolean($cto_connection_type, 'docsis') ?></td>
	</tr>
	
</table>
<div class="clear"></div>
<br /><br />
