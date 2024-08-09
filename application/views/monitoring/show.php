<h2><?php echo __('Monitoring detail of device').' '.$monitor_host->device->name; ?></h2>
<br />

<table class="extended" style="float:left; width:330px;">
	<tr>
		<th><?php echo __('Current state') ?></th>
		<td><span style="color: <?php echo Monitor_host_Model::get_color($monitor_host->state) ?>"><?php echo Monitor_host_Model::get_label($monitor_host->state) ?></span></td>
	</tr>
</table>