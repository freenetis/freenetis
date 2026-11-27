<?php if ($work_report->concept): ?>

<div class="status_message_info"><?php echo __('This report is your concept, you can edit it till you think that it is ready for approval.') ?></div>

<?php echo form::open(url_lang::base() . 'work_reports/concept_change/' . $work_report->id, array('id' => 'article_form', 'method' => 'get')) ?>
	<button type="submit" class="submit" style="width: auto; margin: 5px 0 15px; padding: 5px;"><?php echo __('Send this concept for approval.') ?></button>
	<input type="hidden" name="path_qsurl" value="<?php echo url_lang::current() ?>">
<?php echo form::close() ?>
	
<?php endif; ?>

<h2><?= $is_ticket_report ? __('Ticket work report') : __('Work report') ?></h2>

<?php if ($links): ?>
<br />
<?php echo implode(' | ', $links) ?>
<br />
<?php endif ?>

<br />

<?php if($is_ticket_report) : ?>

<h3><?= __("Ticket detail") ?></h3>
<br />
<table class="extended" cellspacing="0">
	<tr>
		<th><?= __("ID") ?></th>
		<td><?= html::anchor('ticket_system/show/'. $ticket->id, $ticket->id) ?></td>
	</tr>
	<tr>
		<th><?= __("Member") ?></th>
		<td><?= html::anchor('members/show/' . $ticket->member_id, $ticket->member->name) ?></td>
	</tr>
	<tr>
		<th><?= __("Address") ?></th>
		<td><?= $ticket->address_point->to_str() ?></td>
	</tr>
	<tr>
		<th><?= __("Type") ?></th>
		<td><?= callback::ticket_type_field($ticket, 'type') ?></td>
	</tr>
	<tr>
		<th><?= __("Comment") ?></th>
		<td><?= $ticket->comment ?></td>
	</tr>
	<tr>
		<th><?= __("State") ?></th>
		<td><?= callback::ticket_state_field($ticket, 'state') ?></td>
	</tr>
</table>

<br/>
<h3><?= __("Report detail") ?></h3>
<br/>
<?php endif ?>

<table class="extended" style="width: 650px;" cellspacing="0">
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $work_report->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><?php echo callback::work_report_state($work_report, 'report_state') ?></td>
	</tr>
	<tr>
		<th><?php echo $is_ticket_report ? __('Author') : __('Worker') ?></th>
		<td><?php echo html::anchor(url_lang::base() . 'users/show/' . $work_report->user_id, $work_report_model->user->get_full_name()) ?></td>
	</tr>
	<?php if ($work_report->added_by_id && ($work_report->user_id != $work_report->added_by_id)): ?>
	<tr>
		<th><?php echo __('Added by') ?></th>
		<td><?php echo html::anchor(url_lang::base() . 'users/show/' . $work_report->added_by_id, $work_report_model->added_by->get_full_name()) ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Type') ?></th>
		<td>
			<?php if ($is_ticket_report): ?>
				<?= __('Disposable ticket report') ?>
			<?php elseif (empty($work_report->type)): ?>
				<?php echo __('Grouped works') ?>
			<?php else: ?>
				<?php echo __('Work report per month') ?> <?php echo __('for', '', 1) ?>
				<b><?php echo __(date::$months[intval(substr($work_report->type, 5, 6))]) ?> <?php echo substr($work_report->type, 0, 4) ?></b>
			<?php endif ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Description') ?></th>
		<td><?php echo $work_report->description ?></td>
	</tr>
	<?php if(!$is_ticket_report): ?>
	<tr>
		<th><?php echo __('Payment type') ?></th>
        <td><?php echo Job_report_Model::get_name_of_payment_type($work_report_model->payment_type) ?></td>
	</tr>
	<?php if ($work_report->date_from): ?>
	<tr>
		<th><?php echo __('Date from') ?></th>
		<td><?php echo date('j.n. Y', strtotime($work_report->date_from)) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($work_report->date_to): ?>
	<tr>
		<th><?php echo __('Date to') ?></th>
		<td><?php echo date('j.n. Y', strtotime($work_report->date_to)) ?></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('Hours') ?></th>
		<td><?php echo round($work_report->hours, 2) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Payment per hour') ?></th>
		<td><?php echo number_format($work_report->price_per_hour, 2, ',', ' ') . ' ' . __($this->settings->get('currency')) ?></td>
	</tr>
	<?php if ($work_report->km): ?>
	<tr>
		<th><?php echo __('Km') ?></th>
		<td><?php echo round($work_report->km, 2) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Price per kilometre') ?></th>
		<td><?php echo number_format($work_report->price_per_km, 2, ',', ' ') . ' ' . __($this->settings->get('currency')) ?></td>
	</tr>
	<?php endif ?>
	<?php if ($work_report->suggest_amount): ?>
	<tr>
		<th><?php echo __('Suggest amount') ?></th>
		<td><b><?php echo number_format($work_report->suggest_amount, 2, ',', ' ') . ' ' . __($this->settings->get('currency')) ?></b></td>
	</tr>
	<?php endif ?>
	<tr>
		<th><?php echo __('State') ?></th>
		<td><b><?php echo $state_text ?></b></td>
	</tr>
	<?php endif ?>
	<?php if ($work_report->state == Vote_Model::STATE_APPROVED): ?>
		<?php if(Settings::get('finance_enabled') && $work_report->payment_type == Job_report_Model::PAYMENT_BY_CREDIT): ?>
		<tr>
			<th><?php echo __('Confirmed time') ?></th>
			<td><?php echo $transfer->creation_datetime ?></td>
		</tr>
		<tr>
			<th><?php echo __('Rating') ?></th>
			<td><?php echo html::anchor(url_lang::base() . 'transfers/show/' . $transfer->id, number_format($transfer->amount, 2, ',', ' ') . ' ' . __($this->settings->get('currency'))) ?></td>
		</tr>
		<?php else: ?>
		<tr>
			<th><?php echo __('Rating') ?></th>
			<td><b><?php echo number_format($work_report_model->get_rating(), 2, ',', ' ') . ' ' . __($this->settings->get('currency')) ?></b></td>
		</tr>
		<?php endif ?>
	<?php endif ?>
</table>

<?php if($material_grid && $this->acl_check_view('Work_reports_Controller', 'material')) : ?>
<br /><br />
<h3><?php echo __('Material') ?></h3><br/>
<?php echo $material_grid ?>
</br>
<b><?= __("Total")?>:</b> <?= callback::price_vat_field((object)$material_sum, "price") ?><br/>
<?php endif ?>

<br /><br />
<h3><?php echo __('Works') ?></h3>
<?php echo $works_grid ?>
</br>
<b><?= __("Total")?>:</b> <?= $works_sums['h'] ?> h | <?= $works_sums['km'] ?> Km | <?= callback::price_vat_field((object)$works_sums,"price") ?>
