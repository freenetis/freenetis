<?php
/**
 * Invoice sending JS.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("button.submit").live('click', function (){
		
		if (!confirm('<?php echo __('Do you really want to send invoices') ?>?'))
		{
			e.preventDefault();
		}
	});