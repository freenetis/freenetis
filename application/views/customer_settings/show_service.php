<h2><?php echo $headline ?></h2>

<br/>
<?= isset($links) ? implode(' | ', $links) : '' ?> <br/><br/>
<table class="extended" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID')?></th>
		<td><?php echo $service->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name')?></th>
		<td><?php echo $service->name ?></td>
	</tr>
	<tr>
		<th><?php echo __('Description')?></th>
		<td><?php echo $service->description ?></td>
	</tr>
	<tr>
		<th><?php echo __('Visibility')?></th>
		<td><?php echo callback::visibility($service, 'visibility') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Assigned fees')?></th>
		<td>
			<?php foreach($fees as $f): ?>
				<?= $f->fee->name ?><br/>
			<?php endforeach ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Conditional fees') . ' ' . help::hint('conditional_fee_service')?></th>
		<td>
			<?php foreach($cond_fees as $f): ?>
				<?= $f->fee->name ?><br/>
			<?php endforeach ?>
		</td>
	</tr>
</table>
<table class='extended' style='float: left; width: 360px; margin-left: 20px;'>
	<tr>
		<th colspan="2"><?php echo  __('Price') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Common price')?></th>
		<td><?php echo callback::price($service, 'amount') ?></td>
	</tr>
	<?php if($service->benefit_amount && $service->benefit_duration) : ?>
		<tr>
			<th><?php echo __('Benefit price')?></th>
			<td><?php echo  callback::price($service, 'benefit_amount') ?></td>
		</tr>
		<tr>
			<th><?php echo __('Benefit duration')?></th>
			<td><?php echo callback::month_count($service, 'benefit_duration') ?></td>
		</tr>
	<?php endif ?>
	<tr>
		<th colspan="2"><?php echo  __('Activation info') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Valid since') . ' ' . help::hint('service_active_since')?></th>
		<td><?php echo callback::date($service, 'active_since') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Valid until') . ' ' . help::hint('service_active_until')?></th>
		<td><?php echo callback::date($service, 'active_until') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Minimum duration') . ' ' . help::hint('service_minimum_duration')?></th>
		<td><?php echo callback::month_count($service, 'minimum_duration') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Maximum duration') . ' ' . help::hint('service_maximum_duration')?></th>
		<td><?php echo callback::month_count($service, 'maximum_duration') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Free storno') . ' ' . help::hint('service_free_storno')?></th>
		<td><?php echo callback::month_count($service, 'free_storno') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing start') . ' ' . help::hint('service_invoice_start')?></th>
		<td><?php echo Customer_service_Model::get_enum_invoicing_start_type($service->invoicing_start) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Speed class')?></th>
		<td><?php echo html::anchor(
				'speed_classes/show/'.$service->default_speed_class_id,
				$service->default_speed_class
			) ?></td>
	</tr>
	<tr>
		<th colspan="2"><?php echo  __('Invoicing') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Default order')?></th>
		<td><?php echo $service->default_order ? $service->default_order->name : '' ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default invoicing type')?></th>
		<td><?php echo Members_fee_Model::get_invoicing_type($service->default_invoicing_type) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Due days')?></th>
		<td><?php echo $service->default_due_days ?></td>
	</tr>
	<tr>
		<th><?php echo __('Default account assignment')?></th>
		<td><?php echo $account_assignment ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing with date')?></th>
		<td><?php echo callback::boolean($service, 'default_invoicing_with_date') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing with number')?></th>
		<td><?php echo callback::boolean($service, 'default_invoicing_with_number') ?></td>
	</tr>
	<tr>
		<th><?php echo __('Invoicing grouped')?></th>
		<td><?php echo callback::boolean($service, 'default_invoicing_grouped') ?></td>
	</tr>

</table>
<br class="clear" /><br />
</br>
<h3><?= __('Tile sample') ?></h3>
<div class="service-grid">
	<div class='customer-tab' style="margin: 0 30px 30px 0;">
	<?php callback::service_grid_item($service, null, ['href' => '#']) ?>
	</div>
</div>

<br class="clear" /><br />
<?php if(isset($grid)) : ?>
<?= $grid ?>
<?php endif ?>