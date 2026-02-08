<h2><?php echo __('Device') ?> <?php echo $device->name ?></h2>
<br />

<div style="display: grid; grid-column-gap: 50px; grid-template-columns: 400px 400px;">
    <table class="extended" cellspacing="0" style="word-wrap: break-word;">
        <tr>
            <th><?php echo __('Device ID') ?></th>
            <td><?php echo $device->id ?></td>
        </tr>
        <tr>
            <th><?php echo __('Member') ?></th>
            <td><?php echo html::anchor('members/show/'.$device->user->member_id, $device->user->member->name.' ('.$device->user->member_id.')'); ?></td>
        </tr>
        <tr>
            <th><?php echo __('User') ?></th>
            <td><?php echo html::anchor('users/show/'.$device->user_id, $device->user->get_full_name()); ?></td>
        </tr>
        <tr>
            <th><?php echo __('Trade name') ?></th>
            <td><?php echo $device->trade_name ?></td>
        </tr>
        <tr>
            <th><?= ucfirst(__('Last attempt')) ?></th>
            <td><?= $update ? date('H:i:s d. m. Y', $update) : __('Never') ?></td>
        </tr>
    </table>

    <div style='width: 400px; max-height: 200px; overflow-y: auto;'>
        <table class="extended" cellspacing="0" style="word-wrap: break-word; width: 300px;">
            <tr>
                <th colspan="2"><?php echo __('Versions') ?></th>
            </tr>
            <?php foreach($versions as $v) : ?>
            <tr>
                <th><?php echo $v->datetime ?></th>
                <td><?= html::anchor('devices/get_config_backup/' . $device->id .'/'.$v->hash, __('Download'), array('target' => '_blank')) ?></td>
            </tr>
            <?php endforeach ?>
        </table>
    </div>
</div>
<br/>

<table class="extended" style="margin-right:10px; width:730px;">
	<tr>
		<th colspan="2"><?php echo __('Logs') ?></th>
	</tr>
	<tr>
		<td><div style='padding:1em; height: 500px; overflow-y: auto;'><?php echo $logs ?></div></td>
	</tr>
</table>