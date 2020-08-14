	<?php
/**
 * Ticket information javascript view.
 * Autofill contact information in ticket form.
 *  
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	function load_key_number()
	{
		// Autofill new key number which is available
		$.getJSON('<?php echo url_lang::base() ?>/json/get_office_key', {'order_id':$('#order_id').val()}, function (data)
		{
			$('#key_number').val(data.key); 
		});
	}

	load_key_number();

	$('#order_id').live('change', function()
	{
		load_key_number();
	})
	