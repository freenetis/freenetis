<h2><?php echo $headline ?></h2>
<br />

<?php echo form::open() ?>

<?php foreach ($invoice_data as $invoice_id => $invoice): ?>

<?php if (count($invoice_data) > 1): ?>
	<h3>
		<?php echo __('Invoice no') . ' ' . $invoice['invoice_nr'] ?>
		<?php echo html::anchor(
			'invoices/show/'. $invoice_id,
			html::image(array
			(
				'src' => url::base() . 'media/images/icons/grid_action/show.png'
			)),
			array
			(
				'title' => __('Show invoice'),
				'class' => 'popup_link'
			)
		) ?>
	</h3>
<?php endif ?>

<table cellspacing="0" class="form" id="form_table">

<?php foreach ($invoice['groups'] as $group): ?>
	
<tr class="group_title">
	<th colspan="2" class="group"><?php echo $group['label'] ?></th>
</tr>

<?php foreach ($group['items'] as $i => $item): ?>

<tr>
	<th><?php echo form::checkbox(array
	(
		'name' => 'data['.$invoice_id.']['.$group['name'].']['.$i.'][active]',
		'value' => 1,
		'checked' => $item['active']
	)) ?></th>
	<td><?php echo form::input(array
	(
		'name' => 'data['.$invoice_id.']['.$group['name'].']['.$i.'][value]',
		'value' => $item['value']
	)) ?></td>
</tr>

<?php endforeach ?>
<?php endforeach ?>

</table>
<br /><br />

<?php endforeach?>

<?php echo form::button(array
(
	'type' => 'submit',
	'class' => 'submit',
	'value' => __('Send')
)) ?>

<?php echo form::close() ?>