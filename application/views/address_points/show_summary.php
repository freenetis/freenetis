<?php defined('SYSPATH') or die('No direct script access.') ?>
<table class="extended" cellspacing="0" style="width:360px;">
	<tr>
		<th><?php echo __('Address') ?></th>
		<th>
			<?php if ($map_query): ?>
			<a href="http://mapy.cz?q=<?php echo urlencode($map_query) ?>&z=18" target="_blank" style="float: right; text-decoration: none;">
				<?php echo __('Map') ?>
			</a>
			<?php endif ?>
		</th>
	</tr>
	<tr>
		<td colspan="2">
			<?php echo trim($address . ' ' . $town . ' ' . $country) ?>
		</td>
	</tr>
</table>
