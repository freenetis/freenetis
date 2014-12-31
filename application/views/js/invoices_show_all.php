<?php
/**
 * Handles click on Send selected link in invoices/show_all
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	$('#send_selection_link').click(function(e){
		if (!confirm('<?php echo __('Do you really want to send selected invoices') ?>?'))
		{
			e.preventDefault();
		}
	});