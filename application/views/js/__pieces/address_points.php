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

	/**
	 * Update address point inputs with given values
	 * 
	 * @author Michal Kliment
	 * @param string $town
	 * @param string $district
	 * @param string $street
	 * @param string $street_number
	 * @param string $zip_code
	 * @param string $label
	 * @param string $gpsx
	 * @param string $gpsy
	 * @param string $prefix
	 * @return void
	*/
	function update_address(
		town,
		district,
		street,
		street_number,
		zip_code,
		label = '',
		gpsx = '',
		gpsy = '',
		prefix = ''
	)
	{
		var town_id = null;
		var street_id = null;

		$.ajax({
			url: '<?php echo url_lang::base() ?>/json/get_town/1',
			dataType: 'json',
			async: false,
			data: {
				'town': town,
				'district': district,
				'street': street,
				'zip_code': zip_code
			},
			success: function (data) {
				town_id = data.id;
			}
		});

		update_towns();

		$.ajax({
			url: '<?php echo url_lang::base() ?>/json/get_street/1',
			dataType: 'json',
			async: false,
			data: {
				'town_id': town_id,
				'street': street
			},
			success: function (data) {
				street_id = data.id;
			}
		});

		$('#' + prefix + 'named_address_point').val('');
		$('#' + prefix + 'address_point_name').val('');

		$('#' + prefix + 'gpsx').val('');
		$('#' + prefix + 'gpsy').val('');

		reload_options(prefix + 'street_id', 'json/get_streets', {'town_id': town_id});

		$('#' + prefix + 'town_id').val(town_id);
		$('#' + prefix + 'street_id').val(street_id);

		$('#' + prefix + 'street_number').val(street_number).trigger('change');

		if ($('#' + prefix + 'gpsx').val() == '' && $('#' + prefix + 'gpsy').val() == '')
		{
			$('#' + prefix + 'gpsx').val(gpsy);
			$('#' + prefix + 'gpsy').val(gpsx);
		}

		$('#' + prefix + 'whisper_address').val(label);
	}

	/**
	 * Update GPS inputs with given address point values
	 * 
	 * @author Michal Kliment
	 * @param string $prefix
	 * @return void
	*/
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

	/**
	 * Update town inputs from database
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	function update_towns()
	{
		$('select[id*="town_id"]').each(function (){
			
			var prefix = $(this).attr('id').replace('town_id', '');
			var value = $(this).val();

			reload_options(prefix + 'town_id', 'json/get_towns');

			$('#' + prefix + 'town_id').val(value);
		});
	}

	/**
	 * Update street inputs from database
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	function update_streets()
	{
		$('select[id*="street_id"]').each(function (){
			
			var prefix = $(this).attr('id').replace('street_id', '');
			var value = $(this).val();

			reload_options(prefix + 'street_id', 'json/get_streets', {'town_id': $('#' + prefix + 'town_id').val()});

			$('#' + prefix + 'street_id').val(value);
		});
	}

	/**
	 * Load address point inputs from database
	 * 
	 * @author Michal Kliment
	 * @param array $data
	 * @param string $prefix
	 * @return void
	*/
	function load_address_point(data, prefix = '')
	{
		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_address_point',
			dataType: 'json',
			async: false,
			data: data,
			success: function (data) {
				$('#' + prefix + 'address_point_name').val(data['name']);

				if (data.id)
				{
					// set inputs
					$('#' + prefix + 'town_id').val(data['town_id']).trigger('change');
					$('#' + prefix + 'street_id').val(data['street_id']);
					$('#' + prefix + 'street_number').val(data['street_number']);
					$('#' + prefix + 'country_id').val(data['country_id']);
					$('#' + prefix + 'gpsx').val(data['gpsx']);
					$('#' + prefix + 'gpsy').val(data['gpsy']);

					$('#' + prefix + 'allow_invalid').prop('checked', data['street_number'] == '').trigger('change');
				}
			}
		});
    }

	/**
	 * Switch address points
	 * 
	 * @author Michal Kliment
	 * @param string $prefix1
	 * @param string $prefix2
	 * @return void
	*/
	function toggle_addresses(prefix1, prefix2)
	{
		var named_address_point1 = $('#' + prefix1 + 'named_address_point').val();
		var named_address_point2 = $('#' + prefix2 + 'named_address_point').val();

		var address_point_name1 = $('#' + prefix1 + 'address_point_name').val();
		var address_point_name2 = $('#' + prefix2 + 'address_point_name').val();
		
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
		
		$('#' + prefix1 + 'address_point_name').val(address_point_name2);
		$('#' + prefix2 + 'address_point_name').val(address_point_name1);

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

	/**
	 * Whisper address from CUZK to address point inputs
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="whisper_address"]').autocomplete({
		source: function(request, response){
			if (apd_xhr !== null)
				apd_xhr.abort();

			var prefix = this.element[0].id.replace('whisper_address', '');

			apd_xhr = $.ajax({
				url: '<?php echo url_lang::base() ?>json/get_address',
				dataType: 'json',
				data: {
					'ap': request.term
				},
				success: function(data) {
					$('#whisper_address').removeClass('ui-autocomplete-loading');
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

			update_address(
				ui.item.town,
				ui.item.district,
				ui.item.street,
				ui.item.street_number,
				ui.item.zip_code,
				ui.item.label,
				ui.item.gpsx,
				ui.item.gpsy,
				ui.item.prefix
			)
		}
	})
	
	/**
	 * Show/hide required fields
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="allow_invalid"]').live('change', function (){
		var allow_invalid = $(this).is(':checked');
		var prefix = $(this).attr('id').replace('allow_invalid', '');
		// an address that is not used (e.g. unticked domicile) requires nothing,
		// its hidden fields would otherwise block the form from submitting
		var use = $('#' + prefix + 'use');
		var required = !allow_invalid && (!use.length || use.is(':checked'));

		$('#' + prefix + 'street_id').toggleClass('required', required);
		$('#' + prefix + 'street_id').parent().parent().find('label').toggleClass('label_required', required);

		$('#' + prefix + 'street_number').toggleClass('required', required);
		$('#' + prefix + 'street_number').parent().parent().find('label').toggleClass('label_required', required);
	});

	/**
	 * Update towns dropdown on add option
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="town_id"]').live('addOption', function (){
		update_towns();
	});

	/**
	 * Update streets dropdown on add option
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="street_id"]').live('addOption', function (){
		update_streets();
	});

	/**
	 * Update streets dropdown on town change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="town_id"]').live('change', function (){
		var prefix = $(this).attr('id').replace('town_id', '');
		
		reload_options(prefix + 'street_id', 'json/get_streets', {'town_id': $(this).val()});

		var add_link = $('#' + prefix + 'street_id').parent().find('a.popup_link');
		add_link.attr('href', '<?php echo url_lang::base() ?>streets/add/' + $(this).val())
		add_link.attr('id', '');

		dialogs.links.add(add_link);
		
		update_gps(prefix);
	});

	/**
	 * Update address point on street change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="street_id"]').live('change', function (){
		var prefix = $(this).attr('id').replace('street_id', '');
		
		update_gps(prefix);
		
		load_address_point({
			'country_id': $('#' + prefix + 'country_id').val(),
			'town_id': $('#' + prefix + 'town_id').val(),
			'street_id': $('#' + prefix + 'street_id').val(),
			'street_number': $('#' + prefix + 'street_number').val(),
			'gpsx': $('#' + prefix + 'gpsx').val(),
			'gpsy': $('#' + prefix + 'gpsy').val()
		}, prefix);
	});

	/**
	 * Update address point on street number change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="street_number"]').live('change', function (){
		var prefix = $(this).attr('id').replace('street_number', '');
		
		update_gps(prefix);

		load_address_point({
			'country_id': $('#' + prefix + 'country_id').val(),
			'town_id': $('#' + prefix + 'town_id').val(),
			'street_id': $('#' + prefix + 'street_id').val(),
			'street_number': $('#' + prefix + 'street_number').val(),
			'gpsx': $('#' + prefix + 'gpsx').val(),
			'gpsy': $('#' + prefix + 'gpsy').val()
		}, prefix);
	});

	/**
	 * Update address point on GPS change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="gpsx"]').live('change', function (){
		var prefix = $(this).attr('id').replace('gpsx', '');

		load_address_point({
			'country_id': $('#' + prefix + 'country_id').val(),
			'town_id': $('#' + prefix + 'town_id').val(),
			'street_id': $('#' + prefix + 'street_id').val(),
			'street_number': $('#' + prefix + 'street_number').val(),
			'gpsx': $('#' + prefix + 'gpsx').val(),
			'gpsy': $('#' + prefix + 'gpsy').val()
		}, prefix);
	});

	/**
	 * Update address point on GPS change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="gpsy"]').live('change', function (){
		var prefix = $(this).attr('id').replace('gpsy', '');

		load_address_point({
			'country_id': $('#' + prefix + 'country_id').val(),
			'town_id': $('#' + prefix + 'town_id').val(),
			'street_id': $('#' + prefix + 'street_id').val(),
			'street_number': $('#' + prefix + 'street_number').val(),
			'gpsx': $('#' + prefix + 'gpsx').val(),
			'gpsy': $('#' + prefix + 'gpsy').val()
		}, prefix);
	});

	/**
	 * Update address point on country change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="country_id"]').live('change', function (){
		var prefix = $(this).attr('id').replace('country_id', '');
		
		update_gps(prefix);
	});

	/**
	 * Update address point on named address point change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('select[id*="named_address_point"]').change(function () {
        var prefix = $(this).attr('id').replace('named_address_point', '');

        load_address_point({'id': $(this).val()}, prefix);
    });

	/**
	 * Update address point on use change
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$('input[id*="use"]').live('change', function () {

		var prefix = $(this).attr('id').replace('use', '');
		var use = $(this).is(":checked");

		var inputs = $(
			'#' + prefix + 'town_id,' +
			'#' + prefix + 'street_id,' +
			'#' + prefix + 'street_number,' +
			'#' + prefix + 'country_id'
		);

		var trs = inputs.parent().parent();
		var labels = trs.find('label');

		if (!trs.hasClass('dispNone'))
		{
			inputs.toggleClass('required', use);
			trs.toggle(use);
			labels.toggleClass('label_required', use);
		}

		var trs = $(
			'#' + prefix + 'whisper_address,' +
			'#' + prefix + 'named_address_point,' +
			'#' + prefix + 'address_point_name,' +
			'#' + prefix + 'gpsx,' +
			'#' + prefix + 'gpsy'
		).parent().parent();

		if (!trs.hasClass('dispNone'))
		{
			trs.toggle(use);
		}

		var tr = $('#' + prefix + 'allow_invalid').parent().parent().parent();

		if (!tr.hasClass('dispNone'))
		{
			tr.toggle(use);
		}

		// street and street number are required only for a valid address point
		$('#' + prefix + 'allow_invalid').trigger('change');
	});

	$('input[id*="use"]').trigger('change');
	$('input[id*="allow_invalid"]').trigger('change');
