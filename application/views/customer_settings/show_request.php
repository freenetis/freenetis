<h2><?php echo $headline ?></h2>

<br/>
<?= isset($links) ? implode(' | ', $links) : '' ?> <br/><br/>
<table class="extended" style="float:left; width:360px;">
	<tr>
		<th colspan="2"><?php echo  __('Basic information') ?></th>
	</tr>
	<tr>
		<th><?php echo __('ID')?></th>
		<td><?php echo $request->id ?></td>
	</tr>
	<tr>
		<th><?php echo __('Member')?></th>
		<td><?php echo html::anchor(url::base() . 'members/show/' . $request->customer->member_id, $request->customer->member->name) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Customer')?></th>
		<td><?php echo html::anchor(url::base() . 'customer_settings/show_customer/' . $request->customer_id, $request->customer->name) ?></td>
	</tr>
	<tr>
		<th><?php echo __('Request type')?></th>
		<td><?php echo $request->enum_type->value ?></td>
	</tr>
	<tr>
		<th><?php echo __('Text')?></th>
		<td><?php echo $request->text ?></td>
    </tr>
	<tr>
		<th><?php echo __('State')?></th>
		<td><?php echo callback::customer_request_state($request, 'state') ?></td>
    </tr>
	<tr>
		<th><?php echo __('Created at')?></th>
		<td><?php echo date('H:i d. m. Y', strtotime($request->create_date)) ?></td>
    </tr>
</table>
<br class="clear" /><br />
</br>
<?= $chat ?>