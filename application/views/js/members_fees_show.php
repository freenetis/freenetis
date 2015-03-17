<?php
/**
 * Members fees show javascript view.
 * Sets up times.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$(".invoice_generate_link").live('click', function (){
		return window.confirm('<?php echo __('Are you sure') ?>?');
	});