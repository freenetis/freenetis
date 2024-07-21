<?php

/**
 * Adding of member
 * 
 * @author Michal Kliment, Jakub Juračka
 */

// IDE complementation
if (FALSE) : ?><script type="text/javascript">
		<?php endif

		?>

		$("#set_address_point").on("change", function() {
			if(this.checked)
			{
				$('td.simple_adress_format').parent().show();
				$('td.simple_address').parent().show();
				$('td.town_id').parent().show();
				$('td.street_id').parent().show();
				$('td.street_number').parent().show();
				$('td.country_id').parent().show();
				$('td.gpsx').parent().show();
				$('td.gpsy').parent().show();
				$('td.town_id').parent().show();
				$('td.street_id').parent().show();
				$('td.street_number').parent().show();
				$('td.country_id').parent().show();

				$("#simple_adress_format").trigger('change');
			}
			else
			{
				$('td.simple_adress_format').parent().hide();
				$('td.simple_address').parent().hide();
				$('td.town_id').parent().hide();
				$('td.street_id').parent().hide();
				$('td.street_number').parent().hide();
				$('td.country_id').parent().hide();
				$('td.gpsx').parent().hide();
				$('td.gpsy').parent().hide();
				$('td.town_id').parent().hide();
				$('td.street_id').parent().hide();
				$('td.street_number').parent().hide();
				$('td.country_id').parent().hide();
			}
		})

		$("#set_address_point").trigger('change');