<h2><?php echo __('Edit ticket work report') ?></h2>

<br />

<?php echo form::open(url::base(TRUE) . url::current(TRUE), array('id' => 'report_form', 'class' => 'form')) ?>

	<table cellspacing="0" class="form" style="width: 100%">
		<tr>
			<th colspan="3" class="group" style="text-align: left"><?php echo __('Basic information') ?></th>
		</tr>
		<tr>
			<th colspan="3">
				<?= __('Ticket detail') ?>
			</th>
		</tr>
		<tr>
			<td colspan="3">
				<table style="padding-bottom: 30px;">
					<tr>
						<th style="padding: 2px 2px 2px 5px;">ID:</th>
						<td style="padding: 2px 2px 2px 5px;"><?= html::anchor('members/show/' . $ticket->id, $ticket->id, ['target' => '_blank']) ?></td>
					</tr>
					<tr>
						<th style="padding: 2px 2px 2px 5px;"><?= __("Member") ?>:</th>
						<td style="padding: 2px 2px 2px 5px;"><?= html::anchor('members/show/' . $ticket->member->id, $ticket->member->name, ['target' => '_blank']) ?></td>
					</tr>
					<tr>
						<th style="padding: 2px 2px 2px 5px;"><?= __("Type") ?>:</th>
						<td style="padding: 2px 2px 2px 5px;"><?= $ticket->get_ticket_type($ticket->type) ?></td>
					</tr>
					<tr>
						<th style="padding: 2px 2px 2px 5px;"><?= __("Comment") ?>:</th>
						<td style="padding: 2px 2px 2px 5px;"><?= $ticket->comment ?></td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<th colspan="3" ><label><?php echo __('Report comment') ?></label></th>
		</tr>
		<tr>
			<td colspan="3" style="padding: 10px">
				<?php echo form::textarea(array('name' => 'comment', 'style' => 'width: 100%', 'placeholder' => __("Comment") . "..."), $report->description) ?>
			</td>
		</tr>

		<tr>
			<th colspan="3" class="group" style="text-align: left"><?php echo __('Works') ?></th>
		</tr>
		<tr>
			<td colspan="3">
				<table class="report-work-table">
					<thead>
						<th><?= __('Worker') ?></th>
						<th># <?= __('Hours') ?> </th>
						<th># <?= __('Km') ?> </th>
						<th> <?= __('Amount') ?> </th>
						<th><?= __('Comment') ?> </th>
						<th><?= __('Date') ?> </th>
						<th><?= __('Actions') ?> </th>
					</thead>
					<tbody>
						<?php if(count($works)) : ?>
						<?php foreach($works as $index => $w) : ?>
							<?php // Compute hours
								$h = $w->hours;
								$hs = intval($h);
								$ms = round(($h - $hs) * 60);
								$h = ($hs < 10 ? ('0'.$hs) : $hs) . ':' . ($ms < 10 ? ('0'.$ms) : $ms);
							?>
							<tr class="report-work-row">
								<td>
									<select disabled class="select-worker required" name="existing_workers[]">
										<?php foreach($technicians as $id => $val): ?>
											<option value="<?= $id ?>" <?= $id == $w->user_id ? 'selected' : '' ?>><?= $val ?></option>
										<?php endforeach ?>
									</select>
									<input hidden name="existing_work_ids[]" value="<?= $w->id ?>">
								</td>
								<td>
									<input class="time required" value="<?= $h ?>" type="time" name="existing_worker_hours[]"/>
								</td>
								<td>
									<input type="number" value='<?= $w->km ?>' name="existing_worker_kilometres[]"/>
								</td>
								<td>
									<input type="number" min="0" value='<?= $w->suggest_amount ?>' name="existing_worker_amounts[]"/>
								</td>
								<td>
									<input type="text" value="<?= $w->description ?>" name="existing_worker_comments[]"/>
								</td>
								<td>
									<input type="date" class="date" value="<?= $w->date ?>" name="existing_worker_dates[]"/>
								</td>
								<td>
									<?php if($index == (count($works) - 1)) : ?>
										<label class="report-add-row" id="report-add-worker"><img title="<?= __('Add worker')?>" src="/media/images/icons/ico_add.gif"></label>
									<?php endif ?>
								</td>
							</tr>
						<?php endforeach ?>
						<?php else: ?>
						<tr class="report-work-row">
							<td>
								<select class="select-worker required" name="workers[]">
									<?php foreach($technicians as $id => $val): ?>
										<option value="<?= $id ?>" <?= $id == $current_user ? 'selected' : '' ?>><?= $val ?></option>
									<?php endforeach ?>
								</select>
							</td>
							<td>
								<input class="time required" type="time" name="worker_hours[]"/>
							</td>
							<td>
								<input type="number" value='' name="worker_kilometres[]"/>
							</td>
							<td>
								<input type="number" min="0" value='' name="worker_amounts[]"/>
							</td>
							<td>
								<input type="text" name="worker_comments[]"/>
							</td>
							<td>
								<input type="date" class="date" value="" name="worker_dates[]"/>
							</td>
							<td>
								<label class="report-add-row" id="report-add-worker"><img title="<?= __('Add worker')?>" src="/media/images/icons/ico_add.gif"></label>
							</td>
						</tr>
						<?php endif ?>
					</tbody>
				</table>
			</td>
		</tr>

		<tr>
			<th colspan="3" class="group" style="text-align: left"><?php echo __('Material') ?></th>
		</tr>
		<?php if(isset($default_material) && count($default_material)) : ?>
		<tr>
			<th colspan="3" ><label><?php echo __('Standard material') ?></label></th>
		</tr>
		<tr>
			<td colspan="3">
				<table class="report-material-table">
					<thead>
						<th><?= __('Item') ?></th>
						<th><?= __('Comment') ?></th>
						<th># <?= __('Quantity') ?> </th>
						<th><?= __('Units') ?> </th>
						<th><?= __('Price') . " [" . __("unit") . "]" ?> </th>
						<th><?= __('EAN') ?> </th>
						<th><?= __('S/N') ?> </th>
						<th><?= __('P/N') ?> </th>
					</thead>
					<tbody>
						<?php foreach($default_material as $m) : ?>
							<tr class="report-default-material-row">
								<td style="padding-right: 7px;">
									<label><?= $m->name ?></label>
									<input hidden name="material_name[]" value="<?= $m->name ?>">
								</td>
								<td >
									<input type="text" name="material_comment[]" value="<?= $m->comment ?>"/>
								</td>
								<td>
									<input type="number" class="amount" name="material_amount[]" value="<?= $m->quantity ?>"/>
								</td>
								<td>
									<select name="material_units[]">
										<?php foreach(Material_Model::get_all_units() as $units) :?> 
											<option <?= $units == $m->units ? 'selected' : '' ?> value="<?= $units ?>"><?= $units ?></option>
										<?php endforeach ?>
									</select>
								</td>
								<td>
									<input type="number" min="0" name="material_price[]" value="<?= $m->unit_price ?>">
								</td>
								<td>
									<label><?= $m->ean ?></label>
									<input hidden name="material_ean[]" value="<?= $m->ean ?>">
								</td>
								<td>
									<input type="text" name="material_sn[]" value="<?= $m->serial_number ?>"/>
								</td>
								<td>
									<input type="text" name="material_pn[]" value="<?= $m->part_number ?>"/>
								</td>
							</tr>
						<?php endforeach ?>
					</tbody>
				</table>
			</td>
		</tr>
		<?php endif ?>

		<tr>
			<th colspan="3" ><label><?php echo __('Additional material') ?></label></th>
		</tr>
		<tr>
			<td colspan="3">
				<table class="report-material-table">
					<thead>
						<th><?= __('Item') ?></th>
						<th><?= __('Comment') ?></th>
						<th># <?= __('Quantity') ?> </th>
						<th><?= __('Units') ?> </th>
						<th><?= __('Price') . " [" . __("unit") . "]" ?> </th>
						<th><?= __('EAN') ?> </th>
						<th><?= __('S/N') ?> </th>
						<th><?= __('P/N') ?> </th>
						<th><?= __('Actions') ?> </th>
					</thead>
					<tbody>
						<?php foreach($report->job_report_materials as $m) {
							if($m->material->is_default){
								continue;
							}
							?>
							<tr class="report-material-row">
								<td>
									<input type="text" class="material-whisper " name="material_name[]" value="<?= $m->material->name ?>"/>
								</td>
								<td >
									<input type="text" name="material_comment[]" value="<?= $m->comment ?>"/>
								</td>
								<td>
									<input type="number" class="amount" name="material_amount[]" value="<?= $m->quantity ?>"/>
								</td>
								<td>
									<select name="material_units[]">
										<?php foreach(Material_Model::get_all_units() as $units) :?> 
											<option value="<?= $units ?>" <?= $m->units == $units ? 'selected' : '' ?>><?= $units ?></option>
										<?php endforeach ?>
									</select>
								</td>
								<td>
									<input type="number" min="0" name="material_price[]" value="<?= $m->unit_price ?>">
								</td>
								<td>
									<input type="text" name="material_ean[]" value="<?= $m->ean ?>"/>
								</td>
								<td>
									<input type="text" name="material_sn[]" value="<?= $m->serial_number ?>"/>
								</td>
								<td>
									<input type="text" name="material_pn[]" value="<?= $m->part_number ?>"/>
								</td>
								<td>
									<label class="remove-row"><img title="<?= __('Delete')?>" src="/media/images/icons/ico_minus.gif"></label>
								</td>
							</tr>
						<?php } ?>

						<tr class="report-material-row">
							<td>
								<input type="text" class="material-whisper " name="material_name[]"/>
							</td>
							<td >
								<input type="text" name="material_comment[]"/>
							</td>
							<td>
								<input type="number" class="amount" value='1' name="material_amount[]"/>
							</td>
							<td>
								<select name="material_units[]">
									<?php foreach(Material_Model::get_all_units() as $units) :?> 
										<option value="<?= $units ?>"><?= $units ?></option>
									<?php endforeach ?>
								</select>
							</td>
							<td>
								<input type="number" min="0" name="material_price[]">
							</td>
							<td>
								<input type="text" name="material_ean[]"/>
							</td>
							<td>
								<input type="text" name="material_sn[]"/>
							</td>
							<td>
								<input type="text" name="material_pn[]"/>
							</td>
							<td>
								<label class="report-add-row" id="report-add-material"><img title="<?= __('Add item')?>" src="/media/images/icons/ico_add.gif"></label>
							</td>
						</tr>
					</tbody>
				</table>
			</td>
		</tr>
		
	</table>

	<table class="form">
		<tr>
			<td>
				<button id="save_button" type="submit" class="submit" style="width: auto"><?php echo __('Save') ?></button>
			</td>
		</tr>
	</table>

<?php echo form::close() ?>