<?php defined('SYSPATH') or die('No direct script access.') ?>
<table class="extended" cellspacing="0" style="width:360px;">
	<tr>
		<th><?php echo __('Address of connecting place') ?></th>
		<th>
			<?php if (!empty($connecting['map_query'])): ?>
			<a href="http://mapy.cz?q=<?php echo urlencode($connecting['map_query']) ?>&z=18" target="_blank" style="float: right; text-decoration: none;">
				<?php echo __('Map') ?>
			</a>
			<?php endif ?>
		</th>
	</tr>
	<tr>
		<td colspan="2">
			<?php echo trim(($connecting['address'] ?? '') . ' ' . ($connecting['town'] ?? '') . ' ' . ($connecting['country'] ?? '')) ?>
		</td>
	</tr>
	<tr>
		<th><?php echo __('Address of domicile') ?></th>
		<th>
			<?php if (!empty($domicile['map_query'])): ?>
			<a href="http://mapy.cz?q=<?php echo urlencode($domicile['map_query']) ?>&z=18" target="_blank" style="float: right; text-decoration: none;">
				<?php echo __('Map') ?>
			</a>
			<?php endif ?>
		</th>
	</tr>
	<tr>
		<td colspan="2">
			<?php echo trim(($domicile['address'] ?? '') . ' ' . ($domicile['town'] ?? '') . ' ' . ($domicile['country'] ?? '')) ?>
		</td>
	</tr>
</table>
