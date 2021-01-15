<h2><?php echo $headline ?></h2>

<br><br>

<table class="extended" cellspacing="0" style="float:left; width:390px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID') ?></th>
		<td><?php echo $amendment->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Name') ?></th>
		<td><?php echo $amendment->name ?></td>
    </tr>
    <tr>
		<th><?php echo __('Comment') ?></th>
		<td><?php echo $amendment->comment ?></td>
	</tr>
	<tr>
		<th><?php echo __('Start date') ?></th>
		<td><?php echo $amendment->start_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('End date') ?></th>
		<td><?php echo $amendment->end_date ?></td>
	</tr>
	<tr>
		<th><?php echo __('Duration') ?></th>
		<td><?php echo $amendment->duration ?></td>
	</tr>
	<tr>
		<th><?php echo __('Start of invoicing') ?></th>
		<td><?php echo $amendment->invoicing_type ?></td>
	</tr>
	<tr>
		<th><?php echo __('Automatically switch to indefinite period').' '.help::hint('auto_switch_to_indefinite') ?></th>
		<td><?php echo callback::boolean($amendment, 'auto_switch_to_indefinite') ?></td>
    </tr>
    <tr>
		<th><?php echo __('Created by') ?></th>
		<td><?php echo $amendment->user ? $amendment->user->name . ' ' . $amendment->user->surname : '' ?></td>
	</tr>
    <tr>
		<th><?php echo __('Created at') ?></th>
		<td><?php echo date('d. m. Y H:i', strtotime($amendment->datetime)) ?></td>
	</tr>
</table>
<table class="extended" cellspacing="0" style="float:left; width:390px;">
    <?php $total_cost = 0; ?>
	<tr>
		<th colspan="2"><?php echo  __('Fees') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Assigned fees') ?></th>
		<td>
            <?php foreach($amendment->fees as $fee) : ?>
                <?= html::anchor('fees/show/' . $fee->id, $fee->name) ?></br>
                <?php $total_cost += $fee->default_amount ?>
            <?php endforeach ?>
        </td>
	</tr>
	<tr>
		<th><?php echo __('Total') ?></th>
		<td>
            <?= $total_cost ?> Kč
        </td>
	</tr>
</table>

<div class="clear"></div>
<br/><br/>

<h3><?= __("Email and web") ?></h3><br/>
<table class="extended" cellspacing="0" style="float:left; width:50%;">
	<tr>
		<th colspan="2"><?php echo  __('Email') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Subject') ?></th>
		<td><?php echo $amendment->email_subject ?></td>
	</tr>
	<tr>
		<th><?php echo __('Text') ?></th>
		<td><?php echo $amendment->email_text ?></td>
	</tr>
</table>
<table class="extended" cellspacing="0" style="float:left; width:50%;">
	<tr>
		<th colspan="2"><?php echo  __('Web') ?></th>
	</tr>
	<tr>
		<th><?php echo __('Text') ?></th>
		<td><?php echo $amendment->web_text ?></td>
	</tr>
</table>

<div class="clear"></div>
<br/><br/>

<h3><?= __("List of members") ?></h3><br/>
<?= $members->render() ?>