<?php
/**
 * Invoice item information javascript view.
 * Changes options in account assignment and vat rate dropdown in invoice item form.
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#number_select").change(function()
	{
		var select = $("#number_select").val();
		
		if (select != 0)
		{
			$("#number_input").attr('disabled','disabled');
			$("#number_input").val('');
		}
		else
		{
			$("#number_input").removeAttr('disabled');
		}
	});