<?php echo status::render() ?>

<h2><?php echo $headline ?></h2>
<br />

<?php echo form::open() ?>
<?php echo form::hidden('invoice_id', $invoice_id) ?>

<?php
$i = 0;
foreach ($ids as $id)
{
	echo form::hidden('ids['.$i++.']', $id);
}
?>

<h3>
	<?php echo __('Invoice no') . ' ' . $invoice_data['invoice_nr'] ?>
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

<table cellspacing="0" class="form" id="form_table">

<?php foreach ($invoice_data['groups'] as $group): ?>
	
<tr class="group_title">
	<th colspan="2" class="group"><?php echo $group['label'] ?></th>
</tr>

<?php foreach ($group['items'] as $i => $item): ?>

<tr>
	<th><?php echo form::checkbox(array
	(
		'name' => 'data['.$group['name'].']['.$i.'][active]',
		'value' => 1,
		'checked' => $item['active']
	)) ?></th>
	<td><?php echo form::input(array
	(
		'name' => 'data['.$group['name'].']['.$i.'][value]',
		'value' => $item['value']
	)) ?></td>
</tr>

<?php endforeach ?>
<?php endforeach ?>

</table>
<br /><br />

<?php echo form::button(array
(
	'type' => 'submit',
	'class' => 'submit',
	'id'    => 'send',
	'value' => ((!empty($ids) && $ids[0] == -1) || empty($ids) ? __('Send') : __('Send and show next invoice'))
)) ?>

<?php echo form::close() ?>

<br />

<?php echo form::open() ?>

<?php
$i = 0;
foreach ($ids as $id)
{
	echo form::hidden('ids['.$i++.']', $id);
}

echo form::hidden('skip', $invoice_id);

echo form::button(array
(
	'type' => 'submit',
	'class' => 'submit',
	'id'    => 'skip',
	'value' => ((!empty($ids) && $ids[0] == -1) || empty($ids) ? __('Not send') : __('Not send and show next invoice'))
)) ?>


<br /><br />

<?php echo form::close() ?>

<div id="invoice_detail">

</div>

<br /><br />