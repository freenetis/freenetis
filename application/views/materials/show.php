<h2><?php echo $headline ?></h2>
<?php echo implode(' | ', $links) ?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px; margin-right: 10px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $material->id ?></td>
	</tr>
    <tr>
		<th><?php echo __('Name') ?></th>
        <td><?php echo $material->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default units') ?></th>
        <td><?php echo $material->default_units ?></td>
	</tr>
    <tr>
		<th><?php echo __('Default EAN') ?></th>
        <td><?php echo $material->ean ?></td>
    </tr>
    <tr>
		<th><?php echo __('Default serial number') ?></th>
        <td><?php echo $material->serial_number ?></td>
    </tr>
    <tr>
		<th><?php echo __('Default part number') ?></th>
        <td><?php echo $material->part_number ?></td>
    </tr>
    <tr>
		<th><?php echo __('Default unit price') ?></th>
        <td><?php echo $material->default_unit_price ?></td>
    </tr>
    <tr>
		<th><?php echo __('Default item') ?></th>
        <td><?php echo callback::boolean($material, 'is_default') ?></td>
    </tr>
</table>

<br class="clear">
</br>
<h3><?php echo __('Work reports') ?></h3>


<br class="clear">