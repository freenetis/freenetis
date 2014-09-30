<?php
/**
 * Voip calls javascript view.
 * Hides/Shows inputs in time interval selection form.
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$('input[name=interval]:radio').change(function (){

		if ($("#interval_0").is(':checked'))
		{
			$('th.date_day').parent().show();
			$('th.week').parent().hide();
			$('th.month').parent().hide();
			$('th.date_from').parent().hide();
			$('th.date_to').parent().hide();
		}
		else if ($("#interval_1").is(':checked'))
		{
			$('th.date_day').parent().hide();
			$('th.week').parent().show();
			$('th.month').parent().hide();
			$('th.date_from').parent().hide();
			$('th.date_to').parent().hide();
		}
		else if ($("#interval_2").is(':checked'))
		{
			$('th.date_day').parent().hide();
			$('th.week').parent().hide();
			$('th.month').parent().show();
			$('th.date_from').parent().hide();
			$('th.date_to').parent().hide();
		}
		else if ($("#interval_3").is(':checked'))
		{
			$('th.date_day').parent().hide();
			$('th.week').parent().hide();
			$('th.month').parent().hide();
			$('th.date_from').parent().show();
			$('th.date_to').parent().show();
		}
	}).change();