<?php
/**
 * Calculator of VoIP calls javascript view.
 * Hadle AJAX request for getting price of call.
 * 
 * @author Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	/**
	 * Gets price from SIP
	 */
	function get_price()
	{
		var $calculate_voip_call_input = $('#number');
		var $lastrow = $('#price_list tr:last');
	
		$calculate_voip_call_input.attr('disable', 'disable');
		$('#a_calculate').unbind('click');
		
		$('.calc').remove();
		$lastrow.before('<tr class="calc"><td colspan="4"><?php echo __('Wait please') ?>...</td></tr>');
		
		$.getJSON('<?php echo url_lang::base() ?>voip_calls/voip_call_price?provider=' + 
				'<?php echo $provider ?>&from=<?php echo $sip_name ?>&to=' +
			$calculate_voip_call_input.val(), function(data)
		{
			var content = '';
			var first = true;
			
			$.each(data, function(key, val)
			{
				content += '<tr class="calc">';
				
				if (first)
				{
					first = false;
					content += '<td rowspan=' + data.length + '>' + $calculate_voip_call_input.val() + '</td>';
				}
				
				content += '<td>' + val['time_spec'] + '</td>';
				
				if (val['duration_min'] != null && val['duration_step'] != null)
					content += '<td>' + val['duration_min'] + '+' + val['duration_step'] + '</td>';
				else
					content += '<td>---</td>';
					
				content += '<td>' + String(val['price'].toFixed(2)).replace(".", ",") + '&nbsp;<?php echo __(Settings::get('currency')) ?></td>';
				content += "</tr>"
			})

			$('.calc').remove();
			$lastrow.before(content);
			
			$calculate_voip_call_input.removeAttr('disable');
			$('#a_calculate').click(get_price);
			$calculate_voip_call_input.focus();
		});
		
		return false;
	}
	
	/**
	 * On keyup search if input is valid
	 */
	function keyup(event)
	{
		var $calculate_voip_call_input = $('#number');
		var $calculate_voip_call = $('#a_calculate');
		$('#a_calculate').unbind('click');

		if (($calculate_voip_call_input.val().length < 3) ||
			!$calculate_voip_call_input.val().match(/^\d+$/))
		{
			$calculate_voip_call_input.css('border', '1px solid red');
			$calculate_voip_call.css('opacity', 0.5);
			$calculate_voip_call.css('cursor', 'default');
		}
		else
		{
			if (event.which == 13)
			{
				get_price();
			}
			else
			{
				$calculate_voip_call_input.css('border', '1px solid #ccc');
				$calculate_voip_call.css('opacity', 1);
				$calculate_voip_call.css('cursor', 'pointer');
				$('#a_calculate').click(get_price);
			}
		}
	}
	
	// init of calculator
	
	var $calculate_voip_call_input = $('#number');
	var $calculate_voip_call = $('#a_calculate');

	$calculate_voip_call.css('opacity', 0.5);
	$calculate_voip_call.css('cursor', 'default');

	$calculate_voip_call_input.click(function ()
	{
		$calculate_voip_call_input.val('');
		$calculate_voip_call_input.css('color', 'black');
		$calculate_voip_call_input.unbind('click');
		return false;
	});

	$calculate_voip_call_input.keyup(keyup);
	$calculate_voip_call_input.change(keyup);