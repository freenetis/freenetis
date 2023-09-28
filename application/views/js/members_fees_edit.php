<?php
/**
 * Members fees edit javascript view.
 * Sets up datepickers.
 * 
 * @author Michal Kliment, Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	var dates = $( "#from, #to" ).datepicker({
		dateFormat: "yy-mm-dd",
		changeMonth: true,
		changeYear: true,
		onSelect: function( selectedDate )
		{
			var option = this.id == "from" ? "minDate" : "maxDate";
			instance = $(this).data("datepicker");
			date = $.datepicker.parseDate(
				instance.settings.dateFormat ||
				$.datepicker._defaults.dateFormat,
				selectedDate, instance.settings
			);
			dates.not( this ).datepicker("option", option, date);
		}
	});
	
	$.datepicker.regional['<?php echo Config::get('lang') ?>'];

	// Default - hide ip address field
	$('th.ip_address').parent().hide();

	function onChangeContractID()
	{
		var ip_address_type = '<?= Contract_Model::TYPE_AMENDMENT_PUBLIC_IP ?>';
		var id = $('#contract_id').val();
		
		// Check, if selected contract has type for ip address change
		$.getJSON('<?php echo url_lang::base() ?>json/get_contract_type/' + id, function (data)
		{
			if(data.type != ip_address_type)
			{
				$('th.ip_address').parent().hide();
				$('th.ip_address').removeClass('label_required');
				$('td.ip_address').find('input').attr('required', false);
			}
			else
			{
				$('th.ip_address').parent().show();
				$('th.ip_address').addClass('label_required');
				$('td.ip_address').find('input').attr('required', true);
			}
		});
	}

	// On select contract
	$('#contract_id').change(onChangeContractID);

	onChangeContractID()
