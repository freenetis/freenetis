<?php
/**
 * Voip javascript view.
 * Loads options for dropdowns, shows/hides inputs
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	$('#active').change(function ()
	{	
		if($(this).val() == 1)
		{
			$("#email").removeAttr('disabled');
			$("#password").removeAttr('disabled');
			$("#confirm_password").removeAttr('disabled');
		}
		else
		{
			$("#email").attr('disabled','disabled');
			$("#email").val('');
			$("#password").attr('disabled','disabled');
			$("#password").val('');
			$("#confirm_password").attr('disabled','disabled');
			$("#confirm_password").val('');
		}
	}).change();