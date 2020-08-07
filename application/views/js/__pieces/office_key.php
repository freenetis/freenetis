	<?php
/**
 * Ticket information javascript view.
 * Autofill contact information in ticket form.
 *  
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	// Autofill new key number which is available
	$.getJSON('<?php echo url_lang::base() ?>/json/get_office_key', {}, function (data)
		{
			$('#key_number').val(data.key); 
		});
	

	
	