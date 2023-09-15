<?php echo status::render() ?>

<h2><?php echo $headline ?></h2>
<br />

<?php echo form::open() ?>

<h3>
	<?php echo __('OKU code') . ': ' . $mf->oku_code ?>
	<?php echo html::anchor(
		'members_fees/show/' . $mf->id,
		html::image(array
		(
			'src' => 'media/images/icons/grid_action/show.png',
			'title' => __('Show')
		)),
		array
		(
			'target' => '_blank',
			'title' => __('Show'),
			'class' => 'popup_link'
		)
	) ?>
</h3>

<table cellspacing="0" class="form" id="form_table">
	<tr class="group_title">
		<th colspan="2" class="group"><?php echo __('E-mails') ?></th>
	</tr>

	<?php foreach ($contacts as $contact): ?>
	<?php if($contact->type != Contact_Model::TYPE_EMAIL) continue ?>
	<tr>
		<th><?php echo form::checkbox(array
		(
			'name' => 'emails['.$contact->id.'][checked]',
			'value' => 1,
			'checked' => $contact->verified
		)) ?></th>
		<td><?php echo form::input(array
		(
			'name' => 'emails['.$contact->id.'][value]',
			'value' => $contact->value
		)) ?></td>
	</tr>
	<?php endforeach ?>

	<tr class="group_title">
		<th colspan="2" class="group"><?php echo __('Phone numbers') ?></th>
	</tr>

	<?php foreach ($contacts as $contact): ?>
	<?php if($contact->type != Contact_Model::TYPE_PHONE) continue ?>
	<tr>
		<th><?php echo form::checkbox(array
		(
			'name' => 'phones['.$contact->id.'][checked]',
			'value' => 1,
			'checked' => $contact->verified
		)) ?></th>
		<td><?php echo form::input(array
		(
			'name' => 'phones['.$contact->id.'][value]',
			'value' => $contact->value
		)) ?></td>
	</tr>
	<?php endforeach ?>

</table>

<br />

<br /><br />

<?php echo form::button(array
(
	'type' => 'submit',
	'class' => 'submit',
	'id'    => 'send',
	'value' => __('Send')
)) ?>

<?php echo form::close() ?>

<br />
