<h2><?php echo $headline ?></h2>
<?php echo html::anchor('sequences/edit/' . $sequence->id, __('Edit')) ?>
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
	<?php if ($sequence->sequence_id): ?>
	<tr>
		<th><?php echo Sequence_Model::get_type(
			Sequence_Model::has_another_sequence($sequence->type)
		) . ' - ' . __('Sequence') ?></th>
		<td><?php echo html::anchor('sequences/show/' . $sequence->sequence_id, $sequence->sequence) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($sequence->bank_account_id): ?>
	<tr>
		<th><?php echo __('Bank account') ?></th>
		<td><?php echo $sequence->bank_account ?></td>
	</tr>
	<?php endif ?>
</table>

<?php if (count($sequence->external_ids)): ?>
<table class="extended" cellspacing="0" style="margin-left: 30px; float:left; width: 360px;">
	<tr>
		<th colspan="2"><?php echo __('External IDs') ?></th>
	</tr>
<?php foreach ($sequence->external_ids as $external_id): ?>
	<tr>
		<th><?php echo External_id_Model::get_type($external_id->type) ?></th>
		<td><?php echo $external_id->value ?></td>
	</tr>
<?php endforeach ?>
</table>
<?php endif ?>

<div class="clear"></div>
