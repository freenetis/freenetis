<h2><?php echo $headline ?></h2>

<?php
$links = array();

$links[] = html::anchor('members_fees/edit/' . $members_fee->id, __('Edit'));
		
$links[] = html::anchor('members_fees/delete/' . $members_fee->id, __('Delete'), array('class' => 'delete_link'));
		
echo implode(' | ', $links);
?>
<br /><br />

<table class="extended" cellspacing="0" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $members_fee->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $members_fee->fee->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Fee') ?></th>
		<td><?php echo $members_fee->fee_amount ?> <?php echo Settings::get('currency') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Activation date') ?></th>
		<td><?php echo $members_fee->activation_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('Deactivation date') ?></th>
		<td><?php echo $members_fee->deactivation_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing period') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_period($members_fee->invoicing_period) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing type') ?></th>
		<td><?php echo Members_fee_Model::get_invoicing_type($members_fee->invoicing_type) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Contract') ?></th>
		<td><?php echo callback::contract_field($members_fee, 'contract_id') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Speed class') ?></th>
		<td>
		<?php
			if ($members_fee->speed_class_id)
			{
				$ceil = network::speed($members_fee->speed_class->d_ceil);

				if ($members_fee->speed_class->d_ceil != $members_fee->speed_class->u_ceil)
				{
					$ceil = network::speed($members_fee->speed_class->u_ceil) . '/' . network::speed($members_fee->speed_class->d_ceil);
				}

				echo $members_fee->speed_class->name . ' - Ceil '. $ceil . ' - 1:' .$members_fee->speed_class->aggregation;
			}
		?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $members_fee->comment ?></td>
	</tr>
</table>
<div class="clear"></div>
<br /><br />
<?php if ($grid): ?>
<h3><?php echo __('List of all invoicing periods') ?></h3>
<?php echo $grid ?>
<?php endif ?>
