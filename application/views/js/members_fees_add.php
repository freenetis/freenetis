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
	function format_date(date)
	{
		if(!date)
		{
			return "";
		}

		let year = new Intl.DateTimeFormat('en', { year: 'numeric' }).format(date);
		let month = new Intl.DateTimeFormat('en', { month: '2-digit' }).format(date);
		let day = new Intl.DateTimeFormat('en', { day: '2-digit' }).format(date);
		return `${year}-${month}-${day}`;
	}

	// Default - hide ip address field
	$('th.ip_address').parent().hide();

	// On select contract
	$('#contract_id').change(function()
	{
		var ip_address_type = '<?= Contract_Model::TYPE_AMENDMENT_PUBLIC_IP ?>';
		var id = $(this).val();
		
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

		$.getJSON('<?php echo url_lang::base() ?>json/get_contract_limits/' + $('#contract_id').val(), function (data)
		{
			var start_date = Date.parse(data.start_date);
			var end_date = Date.parse(data.end_date);

			var act_date = Date.parse($('#activation_date').val());
			var deact_date = Date.parse($('#deactivation_date').val());

			if(act_date < start_date)
			{
				$('#activation_date').val(format_date(start_date));
			}
			else if(act_date > end_date)
			{
				$('#activation_date').val(format_date(end_date));
			}

			if(!deact_date || deact_date > end_date)
			{
				$('#deactivation_date').val(format_date(end_date));
			}
		});
	});

	$('#deactivation_date').change(function()
	{
		// If contract is set, check end_date
		if($('#contract_id').val())
		{
			$.getJSON('<?php echo url_lang::base() ?>json/get_contract_limits/' + $('#contract_id').val(), function (data)
			{
				var end_date = Date.parse(data.end_date);
				var deact_date = Date.parse($('#deactivation_date').val());

				if(deact_date && end_date && deact_date > end_date)
				{
					alert("<?= __('Cannot set deactivation date (%s) after the assigned contract planned end (%s).', array('_', '_')) ?>")
					$('#deactivation_date').val(format_date(end_date));
				}
			});
		}
	});

	$('#activation_date').change(function()
	{
		// If contract is set, check end_date
		if($('#contract_id').val())
		{
			$.getJSON('<?php echo url_lang::base() ?>json/get_contract_limits/' + $('#contract_id').val(), function (data)
			{
				var start_date = Date.parse(data.start_date);
				var act_date = Date.parse($('#activation_date').val());

				if(act_date && start_date && act_date < start_date)
				{
					alert("<?= __('Cannot set activation date (%s) before the assigned contract planned end (%s).', array('_', '_')) ?>")
					$('#activation_date').val(format_date(start_date));
				}
			});
		}
	});
