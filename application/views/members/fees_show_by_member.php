<h2><?php echo __('List of tariffs of member') . ' ' . $member->name ?></h2>
<br />
<?php echo form::open(url_lang::base().'members_fees/show_by_member/' . $member->id) ?>
	<label style="margin-right: 10px;"><strong><?= __("Grouping items") ?></strong></label>
	<select name="grouping_type" onchange="this.form.submit()">
		<option <?= Members_fees_Controller::GROUPING_BY_SERVICE == $active_grouping ? 'selected' : '' ?> value='<?= Members_fees_Controller::GROUPING_BY_SERVICE ?>'><?= __('Group by service') ?></option>
		<option <?= Members_fees_Controller::GROUPING_BY_TYPE == $active_grouping ? 'selected' : '' ?> value='<?= Members_fees_Controller::GROUPING_BY_TYPE ?>'><?= __('Group by type') ?></option>
	</select>
<?php echo form::close() ?><br />
<?php echo implode(' | ', $links) ?>
<br />

<?php if($active_grouping == Members_fees_Controller::GROUPING_BY_TYPE) : ?>
	<?php foreach ($fee_types as $fee_type_id => $fee_type): ?>
		<br /><br />
		<h3><?php echo __('Type') ?> <?php echo $fee_type ?></h3>
		<?php echo $members_fees_grids[$fee_type_id] ?>
	<?php endforeach ?>
<?php elseif($active_grouping == Members_fees_Controller::GROUPING_BY_SERVICE) : ?>
	<?php foreach ($fee_types as $fee_type_id => $fee_type): ?>
		<br /><br />
		<h3><?= $fee_type ? (__('Service') . ": $fee_type") : "Poplatky, které nejsou součástí žádné služby" ?></h3>
		<?php echo $members_fees_grids[$fee_type_id] ?>
	<?php endforeach ?>
<?php endif ?>
	
<?php if (!count($fee_types)): ?>
	<br />
	<br />
	<b><?php echo __('This member has default system member fee %d %s.', array(0 => $default_fee, 1 => __($this->settings->get('currency')))) ?></b>
	<?php
 endif ?>