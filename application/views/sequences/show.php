<h2><?php echo $headline ?></h2>
<?php echo html::anchor('sequences/edit/' . $sequence->id, __('Edit')) ?> | 
<?php echo html::anchor('sequences/delete/' . $sequence->id, __('Delete'), array('class' => 'delete_link')) ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $sequence->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $sequence->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td><?php echo __(Sequence_Model::get_type($sequence->type)) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Prefix') ?></th>
		<td><?php echo $sequence->prefix ?></td>
	</tr>
	<tr>
		<th><?php echo __('Starting value') ?></th>
		<td><?php echo $sequence->starting_value ?></td>
	</tr>
	<tr>
		<th><?php echo __('Length') ?></th>
		<td><?php echo $sequence->num_length ?></td>
	</tr>
	<tr>
		<th><?php echo __('Active') ?></th>
		<td><?php echo callback::boolean($sequence, 'active') ?></td>
	</tr>
</table>
<div class="clear"></div>
