<?php
/**
 * Application address point street callback.
 * 
 * @author Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	var street_add_url = $('#street_id').next().attr('href');

	// $('#town_id, #domicile_town_id').live("change", function ()
	$("#town_id, #domicile_town_id, #prev_town_id, #prev_domicile_town_id, #curr_town_id, #curr_domicile_town_id").live("change", function ()
	{
		var options;
		var $street;
		var prev_val;

		if ($(this).attr('id') == 'town_id')
		{
			$street = $('#street_id');
		}
		else if($(this).attr('id') == 'domicile_town_id')
		{
			$street = $('#domicile_street_id');
		}
		else if($(this).attr('id') == 'prev_domicile_town_id')
		{
			$street = $('#prev_domicile_street_id');
		}
		else if($(this).attr('id') == 'curr_domicile_town_id')
		{
			$street = $('#curr_domicile_street_id');
		}
		else if($(this).attr('id') == 'prev_town_id')
		{
			$street = $('#prev_street_id');
		}
		else
		{
			$street = $('#curr_street_id');
		}
		
		prev_val = $street.val();
		first_option_text = $street.find("option[value='']").text();
		
		$street.html('');

		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_streets_by_town',
			async: false,
			data: { town_id: $(this).val() },
			dataType: 'json',
			success: function(data)
			{
				$street.append($('<option></option>')
		 			.attr('value', '')
		 			.text(first_option_text));

				for (i in data)
				{
					$street.append($('<option></option>')
						.attr('value', data[i])
						.text(i));
				}

				$street.val(prev_val);
				$street.trigger('change');
			}
		});

		if (street_add_url)
		{
			var url_pieces = explode('?', street_add_url);

			url_pieces[0] += '/' + $(this).val();

			link = $street.next()
				.removeAttr('id')
				.attr("href", implode("?", url_pieces));

			dialogs.links.add(link);
		}
	});
	
	$("#town_id, #domicile_town_id, #prev_town_id, #prev_domicile_town_id, #curr_town_id, #curr_domicile_town_id").trigger('change');
	
	$('#prev_street_id').live('change', function()
	{
		$('#prev_town_id').trigger('change');
	});
	
	$('#prev_domicile_street_id').live('change', function()
	{
		$('#prev_domicile_town_id').trigger('change');
	});
	
	$('#curr_street_id').live('change', function()
	{
		$('#curr_town_id').trigger('change');
	});
	
	$('#curr_domicile_street_id').live('change', function()
	{
		$('#curr_domicile_town_id').trigger('change');
	});
	
	$('#user_id').live('change', function()
	{
		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_user_address',
			async: false,
			data: {user_id: $(this).val()},
			dataType: 'json',
			success: function(data)
			{
				$('#town_id').val(data['town_id']).change();
				$('#street_id').val(data['street_id']);
				$('#country_id').val(data['country_id']);
				$('#street_number').val(data['street_number']).change();
			}
		});
	});
	
