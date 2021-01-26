<?php
/** 
 *  
 * @author Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	var price = $("#price");
	var benefit_price = $('#benefit_price');
	var fees = $('#fees');
	var cond_fees = $('#cond_fees');
	var benefit_checkbox = $('#benefit');
	var active_since = $('#active_since');
	var active_until = $('#active_until');

	// In default, hide benefit form detail
	$(benefit_price).parent().parent().hide();
	$('#benefit_duration').parent().parent().hide();

	// Show benefit form if checked
	$(benefit_checkbox).change(function()
	{
		if(this.checked)
		{
			$(benefit_price).parent().parent().show();
			$('#benefit_duration').parent().parent().show();
		}
		else
		{
			$(benefit_price).parent().parent().hide();
			$('#benefit_duration').parent().parent().hide();
		}
	});

	// Before submit, validate data
	$('form').submit(function()
	{
		var since = new Date($(active_since).val());
		var until = new Date($(active_until).val());
		var current = new Date();

		// Check dates
		if(!isNaN(until.getTime()))
		{
			if(since > until)
			{
				alert("<?= __("Valid until cannot be smaller then valid since.") ?>");
				return false;
			}
		}

		// Check duration
		var minimum = parseInt($('#minimum_duration').val());
		var maximum = parseInt($('#maximum_duration').val());

		if(minimum != -1 && maximum != -1 && minimum > maximum)
		{
			alert("<?= __("Minimum duration cannot be higher then maximum duration.") ?>");
			return false;
		}

		// Check benefit price
		var benefit_price = $('#benefit_price').val();

		if(benefit_price > price.val())
		{
			alert("<?= __("Benefit price cannot be higher than normal price.") ?>");
			return false;
		}
	});