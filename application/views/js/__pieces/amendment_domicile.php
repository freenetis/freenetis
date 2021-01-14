<?php
/**
 * Domicile javascript view.
 * During adding/editing of amendment, toogle domicile fields.
 * 
 * @author Michal Kliment, Ondřej Fibich, Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	// toogle domicile fields on member editing/adding
	function update_domicile_fields()
	{
		if ($("#prev_use_domicile:checked").val() != null)
		{
			$("[id^='prev_domicile']").parent().parent().show();
			// $("#toggle_addresses_button").show();
		}
		else
		{
			$("[id^='prev_domicile']").parent().parent().hide();
			// $("#toggle_addresses_button").hide();
		}

		if ($("#curr_use_domicile:checked").val() != null)
		{
			$("[id^='curr_domicile']").parent().parent().show();
			// $("#toggle_addresses_button").show();
		}
		else
		{
			$("[id^='curr_domicile']").parent().parent().hide();
			// $("#toggle_addresses_button").hide();
		}
	}
	
	// toogle domicile
	update_domicile_fields();
	// toogle domical on use_domicile change
	$("#prev_use_domicile").change(update_domicile_fields);
	$("#curr_use_domicile").change(update_domicile_fields);
