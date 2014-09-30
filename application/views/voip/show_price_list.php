<h2>
	<?php echo $headline ?>
</h2>

<br />
<table class="extended" cellspacing="0" style="width:730px;" id="price_list">
	<tr>
		<th colspan="5"><?php echo __('Price list') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Destination') ?></th>
		<th><?php echo __('Time') ?></th>
		<th><?php echo __('Pricing') ?></th>
		<th><?php echo __('Price') ?></th>
	</tr>
	<?php
		$first = true;
		foreach ($fixed_price as $row): ?>
			<tr>
				<?php if ($first): $first = false; ?>
					<td rowspan="<?php echo count($fixed_price) ?>"><?php echo __('Fixed line') ?></td>
				<?php endif; ?>
				<td><?php echo $row['time_spec'] ?></td>
				<td><?php echo !empty($row['duration_min']) && !empty($row['duration_step']) ?
									$row['duration_min'] . '+'  . $row['duration_step'] : '---' ?></td>
				<td><?php echo number_format($row['price'], 2, ',', ' ') . 
								' ' . __(Settings::get('currency')) ?></td>
			</tr>
	<?php endforeach; ?>
			
	<?php
		$first = true;
		foreach ($cellphone_price as $row): ?>
			<tr>
				<?php if ($first): $first = false; ?>
					<td rowspan="<?php echo count($cellphone_price) ?>"><?php echo __('Cellphone operator') ?></td>
				<?php endif; ?>
				<td><?php echo $row['time_spec'] ?></td>
				<td><?php echo !empty($row['duration_min']) && !empty($row['duration_step']) ?
									$row['duration_min'] . '+'  . $row['duration_step'] : '---' ?></td>
				<td><?php echo number_format($row['price'], 2, ',', ' ') . 
								' ' . __(Settings::get('currency')) ?></td>
			</tr>
	<?php endforeach; ?>
			
			
	<?php
		foreach ($voip_prices as $key => $price):
			$first = true;
			foreach ($price as $row): ?>
				<tr>
					<?php if ($first): $first = false; ?>
						<td rowspan="<?php echo count($price) ?>"><?php echo __('VoIP') . ' - ' . $key ?></td>
					<?php endif; ?>
					<td><?php echo $row['time_spec'] ?></td>
					<td><?php echo !empty($row['duration_min']) && !empty($row['duration_step']) ?
									$row['duration_min'] . '+'  . $row['duration_step'] : '---' ?></td>
					<td><?php echo number_format($row['price'], 2, ',', ' ') . 
									' ' . __(Settings::get('currency')) ?></td>
				</tr>
	<?php
			endforeach;
		endforeach; ?>

	<tr>
		<td colspan="4" style="padding: 8px;">
			<input type="text" name="number" id="number" value="<?php echo __('Phone number') ?>" style="width: 110px; color: #ccc" />
			<a id="a_calculate" style="text-decoration: none;" title="<?php echo __('Calculate') ?>">
				<img src="<?php echo url::base() ?>media/images/icons/calculate.png" width="16" height="16" alt="<?php echo __('Calculate') ?>" style="vertical-align: middle;"/>
			</a>
			<?php echo __('Calulate price for call to any number') ?>
		</td>
	</tr>
</table>