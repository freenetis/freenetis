<?php
/**
 * Application address point database callback
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type='text/javascript'><?php endif

?>
	var apd_xhr = null;

	$('input[id*="simple_address"]').autocomplete({
		source: function(request, response){
			if (apd_xhr !== null)
				apd_xhr.abort();

			var prefix = this.element[0].id.replace('simple_address', '');

			apd_xhr = $.ajax({
				url: '<?php echo url::base() ?>cs/json/get_address',
				dataType: 'json',
				data: {
					'ap': request.term
				},
				success: function(data) {
					$('#simple_address').removeClass('ui-autocomplete-loading');
					if(!data)
					{
						return;
					}
					response( $.map(data, function ( item ) {
						return {
							label: item.address,
							town: item.town,
							district: item.district,
							street: item.street,
							street_number: item.street_number,
							zip_code: item.zip_code,
							gpsx: item.gpsx,
							gpsy: item.gpsy,
							prefix: prefix
						}
					}));
					
					apd_xhr = null;
				},
				error: function(data){
					console.log(data);
				}
			});
		},
		minLength: 3,
		select: function(event, ui) {

			var town_id = null;
			var street_id = null;

			$.ajax({
				url: '<?php echo url_lang::base() ?>/json/get_town/1',
				dataType: 'json',
				async: false,
				data: {
					'town': ui.item.town,
					'district': ui.item.district,
					'street': ui.item.street,
					'zip_code': ui.item.zip_code
				},
				success: function (data) {
					town_id = data.id;
				}
			});

			reload_options(ui.item.prefix + 'town_id', 'json/get_towns');

			$.ajax({
				url: '<?php echo url_lang::base() ?>/json/get_street/1',
				dataType: 'json',
				async: false,
				data: {
					'town_id': town_id,
					'street': ui.item.street
				},
				success: function (data) {
					street_id = data.id;
				}
			});

			$('#' + ui.item.prefix + 'gpsx').val('');
			$('#' + ui.item.prefix + 'gpsy').val('');

			reload_options(ui.item.prefix + 'street_id', 'json/get_streets', {'town_id': town_id});

			$('#' + ui.item.prefix + 'town_id').val(town_id);
			$('#' + ui.item.prefix + 'street_id').val(street_id);

			$('#' + ui.item.prefix + 'street_number').val(ui.item.street_number).trigger('change');

			if ($('#' + ui.item.prefix + 'gpsx').val() == '' && $('#' + ui.item.prefix + 'gpsy').val() == '')
			{
				$('#' + ui.item.prefix + 'gpsx').val(ui.item.gpsy);
				$('#' + ui.item.prefix + 'gpsy').val(ui.item.gpsx);
			}
		}
	})
	
	$('input[id*="allow_invalid"]').live('change', function (){
		var allow_invalid = $(this).is(':checked');
		var prefix = $(this).attr('id').replace('allow_invalid', '');

		$('#' + prefix + 'street_id').toggleClass('required', !allow_invalid);
		$('#' + prefix + 'street_id').parent().parent().find('label').toggleClass('label_required', !allow_invalid);

		$('#' + prefix + 'street_number').toggleClass('required', !allow_invalid);
		$('#' + prefix + 'street_number').parent().parent().find('label').toggleClass('label_required', !allow_invalid);
	});

	$('input[id*="allow_invalid"]').trigger('change');

	function update_gps(prefix)
	{
		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_gps_by_address/',
			dataType: 'json',
			async: false,
			data: {
				'street_id':		$('#' + prefix + 'street_id').val(),
				'street_number':	$('#' + prefix + 'street_number').val(),
				'town_id':			$('#' + prefix + 'town_id').val(),
				'country_id':		$('#' + prefix + 'country_id').val()
			},
			success: function(data) {
				
				$('#' + prefix + 'gpsx').val('');
				$('#' + prefix + 'gpsy').val('');
				
				if (data)
				{
					$('#' + prefix + 'gpsx').val(data.gpsx);
					$('#' + prefix + 'gpsy').val(data.gpsy);
				}
			}
		});
	}

	$('select[id*="town_id"]').live('change', function (){
		var prefix = $(this).attr('id').replace('town_id', '');
		
		reload_options(prefix + 'street_id', 'json/get_streets', {'town_id': $(this).val()});
		update_gps(prefix);
	});

	$('select[id*="street_id"]').live('change', function (){
		update_gps(
			$(this).attr('id').replace('street_id', '')
		);
	});

	$('input[id*="street_number"]').live('change', function (){
		update_gps(
			$(this).attr('id').replace('street_number', '')
		);
	});

	$('select[id*="country_id"]').live('change', function (){
		update_gps(
			$(this).attr('id').replace('country_id', '')
		);
	});

	$('select[id*="named_address_point"]').change(function () {
        var prefix = $(this).attr('id').replace('named_address_point', '');

        if ($(this).val().length) {
            // named address point ID
            var napid = $(this).val();

            $.ajax({
              	url: '<?php echo url::base() ?>cs/json/get_named_address_point',
              	dataType: 'json',
				async: false,
              	data: 'id=' + napid,
              	success: function (data) {
              		// set inputs
              		$('#' + prefix + 'town_id').val(data['town_id']).trigger('change');
              		$('#' + prefix + 'street_id').val(data['street_id']);
              		$('#' + prefix + 'street_number').val(data['street_number']);
              		$('#' + prefix + 'country_id').val(data['country_id']);
					$('#' + prefix + 'gpsx').val(data['gpsx']);
					$('#' + prefix + 'gpsy').val(data['gpsy']);

					$('#' + prefix + 'allow_invalid').prop('checked', data['street_number'] == '');
              	}
            });
        }
    });

	function toggle_addresses(prefix1, prefix2)
	{
		var named_address_point1 = $('#' + prefix1 + 'named_address_point').val();
		var named_address_point2 = $('#' + prefix2 + 'named_address_point').val();
		
		var allow_invalid1 = $('#' + prefix1 + 'allow_invalid').is(':checked');
		var allow_invalid2 = $('#' + prefix2 + 'allow_invalid').is(':checked');
		
		var town_id1 = $('#' + prefix1 + 'town_id').val();
		var town_id2 = $('#' + prefix2 + 'town_id').val();
		
		var street_id1 = $('#' + prefix1 + 'street_id').val();
		var street_id2 = $('#' + prefix2 + 'street_id').val();
		
		var street_number1 = $('#' + prefix1 + 'street_number').val();
		var street_number2 = $('#' + prefix2 + 'street_number').val();
		
		var country_id1 = $('#' + prefix1 + 'country_id').val();
		var country_id2 = $('#' + prefix2 + 'country_id').val();
		
		var gpsx1 = $('#' + prefix1 + 'gpsx').val();
		var gpsx2 = $('#' + prefix2 + 'gpsx').val();
		
		var gpsy1 = $('#' + prefix1 + 'gpsy').val();
		var gpsy2 = $('#' + prefix2 + 'gpsy').val();
		
		$('#' + prefix1 + 'named_address_point').val(named_address_point2);
		$('#' + prefix2 + 'named_address_point').val(named_address_point1);

		$('#' + prefix1 + 'allow_invalid').prop('checked', allow_invalid2);
		$('#' + prefix2 + 'allow_invalid').prop('checked', allow_invalid1);
		
		$('#' + prefix1 + 'town_id').val(town_id2).trigger('change');
		$('#' + prefix2 + 'town_id').val(town_id1).trigger('change');

		$('#' + prefix1 + 'street_id').val(street_id2);
		$('#' + prefix2 + 'street_id').val(street_id1);

		$('#' + prefix1 + 'street_number').val(street_number2);
		$('#' + prefix2 + 'street_number').val(street_number1);

		$('#' + prefix1 + 'country_id').val(country_id2);
		$('#' + prefix2 + 'country_id').val(country_id1);

		$('#' + prefix1 + 'gpsx').val(gpsx2);
		$('#' + prefix2 + 'gpsx').val(gpsx1);

		$('#' + prefix1 + 'gpsy').val(gpsy2);
		$('#' + prefix2 + 'gpsy').val(gpsy1);
	}

	// toogle use of address point
	$('input[id*="use"]').live('change', function () {

		var prefix = $(this).attr('id').replace('use', '');
		var use = $(this).is(":checked");

		$('[id^="' + prefix + '"]').parent().parent().toggle(use);
		$('#' + prefix + 'town_id').toggleClass('required', use);
		$('#' + prefix + 'town_id').parent().parent().find('label').toggleClass('label_required', use);
		$('#' + prefix + 'country_id').toggleClass('required', use);
		$('#' + prefix + 'country_id').parent().parent().find('label').toggleClass('label_required', use);
		$('#' + prefix + 'use').parent().parent().show();
	});

	// toggle address with domicile
	$("#domicile_toggle_addresses").live('click', function (){
		toggle_addresses('', 'domicile_');
	});
	
	$("#domicile_use").parent().append("<button id='domicile_toggle_addresses' type='button' class='submit' title='<?php echo __('Toggle address of connecting place with domicile') ?>'><img src='<?php echo url::base() ?>media/images/icons/reload.png'><?php echo __('Toggle addresses') ?></button>");
