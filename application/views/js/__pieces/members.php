<?php
/**
 * Members add.
 * 
 * @author Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	// on enable of VS generation, disable VS field
	$('#variable_symbol_generate', context).change(function ()
	{
		if ($(this).is(':checked'))
		{
			$('#variable_symbol', context).attr('disabled', true);	
		}
		else
		{
			$('#variable_symbol', context).removeAttr('disabled').focus();
		}
	}).trigger('change');
	
	$("#organization_identifier").parent().append('<img id="load-from-ares-button" src="<?php echo url::base() ?>media/images/icons/reload.png" title="<?php echo __('Load data about member from ARES') ?>">');
	
	/**
	 * Loads inputs from ARES data
	 * 
	 * @author Lukáš Dulík, Michal Kliment
	 * @param {type} parameters
	 * @param {type} button
	 * @returns {Boolean}
	 */
	function load_inputs_from_ares_data (parameters, button)
	{
		var loader = '<?php echo url::base() ?>media/images/icons/animations/ajax-loader.gif';
		
		if (button.attr('src') == loader)
			return false; // waiting
	
		var oldSrc = button.attr('src');
		button.attr('src', loader);
		
		$.ajax({
			url: '<?php echo url_lang::base() ?>/json/load_member_data_from_ares/',
			dataType: 'json',
			async: false,
			data: parameters,
			success:  function(data) {
				if (data.state)
				{
					$("#membername").val(data.name);
					$("#name").val(data.firstname);
					$("#surname").val(data.lastname);
					$("#organization_identifier").val(data.organization_identifier);
					$("#vat_organization_identifier").val(data.vat_organization_identifier);

					update_address(
						data.town,
						data.quarter,
						data.street,
						data.street_number,
						data.zip_code
					);
				}
			
				button.attr('src', oldSrc);
			}
		});		
	}
	
	/**
	 * Loads inputs from ARES data
	 * 
	 * @author Lukáš Dulík, Michal Kliment
	*/
	$("#load-from-ares-button").live('click', function (){
		
		var organization_identifier = $("#organization_identifier").val();
		var name = $("#membername").val();
		var town_id = $("#town_id").val();
		var $this = $(this);
		
		// organization identifier is set
		if (organization_identifier != '')
		{	
			// try find data by organization identifier
			load_inputs_from_ares_data ({'organization_identifier': organization_identifier}, $this);
		}
		else
		{
			// try find data by name and town
			load_inputs_from_ares_data({'name': name, 'town_id': town_id}, $this);	
		}
		
	});

	// toggle address with domicile
	$("#domicile_toggle_addresses").live('click', function (){
		toggle_addresses('', 'domicile_');
	});
	
	$("#domicile_use").parent().append("<button id='domicile_toggle_addresses' type='button' class='submit' title='<?php echo __('Toggle address of connecting place with domicile') ?>'><img src='<?php echo url::base() ?>media/images/icons/reload.png'><?php echo __('Toggle addresses') ?></button>");