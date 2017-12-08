<?php echo status::render() ?>

<h2><?php echo $headline ?></h2>
<br />

<?php echo form::open() ?>

<?php foreach ($invoices_data as $invoice_id => $invoice_data): ?>

	<h3>
		<?php echo __('Invoice no') . ' ' . $invoice_data['invoice_nr'] ?>
		<?php echo html::anchor(
			'invoices/show/' . $invoice_id,
			html::image(array
			(
				'src' => 'media/images/icons/grid_action/show.png',
				'title' => __('Show invoice')
			)),
			array
			(
				'target' => '_blank',
				'title' => __('Show invoice'),
				'class' => 'popup_link'
			)
		) ?>
	</h3>

	<table cellspacing="0" class="form" id="form_table">

		<tr class="group_title">
			<th colspan="2" class="group"><?php echo __('E-mails') ?></th>
		</tr>

		<?php foreach ($invoice_data['emails'] as $i => $email): ?>
		<tr>
			<th><?php echo form::checkbox(array
			(
				'name' => 'invoices['.$invoice_id.'][emails]['.$i.'][checked]',
				'value' => 1,
				'checked' => $email['checked']
			)) ?></th>
			<td><?php echo form::input(array
			(
				'name' => 'invoices['.$invoice_id.'][emails]['.$i.'][value]',
				'value' => $email['value']
			)) ?></td>
		</tr>
		<?php endforeach ?>

		<tr>
			<th><?php echo form::checkbox(array
			(
				'name' => 'invoices['.$invoice_id.'][emails]['.count($invoice_data['emails']).'][checked]',
				'value' => 1,
				'checked' => FALSE
			)) ?></th>
			<td><?php echo form::input(array
			(
				'name' => 'invoices['.$invoice_id.'][emails]['.count($invoice_data['emails']).'][value]',
				'value' => ''
			)) ?></td>
		</tr>

		<?php if (module::e('sms')): ?>

		<tr class="group_title">
			<th colspan="2" class="group"><?php echo __('SMS') ?></th>
		</tr>

		<?php foreach ($invoice_data['phones'] as $i => $phone): ?>
		<tr>
			<th><?php echo form::checkbox(array
			(
				'name' => 'invoices['.$invoice_id.'][phones]['.$i.'][checked]',
				'value' => 1,
				'checked' => $phone['checked']
			)) ?></th>
			<td><?php echo form::input(array
			(
				'name' => 'invoices['.$invoice_id.'][phones]['.$i.'][value]',
				'value' => $phone['value']
			)) ?></td>
		</tr>
		<?php endforeach ?>

		<tr>
			<th><?php echo form::checkbox(array
			(
				'name' => 'invoices['.$invoice_id.'][phones]['.count($invoice_data['phones']).'][checked]',
				'value' => 1,
				'checked' => FALSE
			)) ?></th>
			<td><?php echo form::input(array
			(
				'name' => 'invoices['.$invoice_id.'][phones]['.count($invoice_data['phones']).'][value]',
				'value' => ''
			)) ?></td>
		</tr>

		<?php endif ?>

	</table>

	<br />

<?php endforeach ?>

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

<?php echo $pagination ?>

<?php echo $selector ?>
