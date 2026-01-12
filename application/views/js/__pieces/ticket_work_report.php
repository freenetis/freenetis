	<?php
/**
 * Ticket information javascript view.
 * Autofill contact information in ticket form.
 *  
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	
/**
 * Updates select lists - disables already selected values
 * 
 */
function update_select_lists(classname)
{
	return;
	let elements = $('.' + classname);

	if(!elements)
	{
		return;
	}

	let selected_ids = [];
	let filtered = [];

	$(elements).each(function()
	{
		let v = $(this).children('option:selected').val();

		if(selected_ids.includes(v))
		{
			return;
		}

		selected_ids.push(v);
	});

	$(elements).each(function()
	{
		$(this).children('option').removeAttr('disabled');

		let selected = $(this).children('option:selected').val();
		let sw = false;

		if(!filtered.includes(selected))
		{
			sw = selected;
			filtered.push(selected);
		}

		$(this).children('option').each(function()
		{
			let v = $(this).val();

			if(sw && v == selected)
			{
				return;
			}
			else if(selected_ids.includes(v))
			{
				$(this).attr('disabled', 'true');
			}
		});

		// Select first enabled element
		$(this).children('option').removeAttr('selected');

		if(sw)
		{
			$(this).val(sw);
		}
	});	
}

/**
 * Sleep function
 */
function sleep(ms) {
	return new Promise(resolve => setTimeout(resolve, ms));
}

var current_whisper_input = null;

$(document).ready(function ()
{		
	// Frontend validation of form before submiting
	$('#report_form').submit(function()
	{
		let is_valid = true;

		// Check all required
		$('input.required').each(function()
		{
			$(this).removeClass('error');
			let v = $(this).val();

			if(!v)
			{
				$(this).addClass('error');
				is_valid = false;
			}
		});

		// Check if filled items has amount
		$('.report-material-row').each(function()
		{
			let name = $(this).find('[name^="material_name"]')[0];
			let amount = $(this).find('[name^="material_amount"]')[0];
			let units = $(this).find('[name^="material_units"]')[0];

			// Delete rows without name
			if(!$(name).val() && $(this).index() > 0)
			{
				$(this).remove();
				return;
			}

			if($(name).val())
			{
				if(!$(amount).val())
				{
					$(amount).removeClass('error');
					$(amount).addClass('error');
					is_valid = false;
				}

				if(!$(units).val())
				{
					$(units).removeClass('error');
					$(units).addClass('error');
					is_valid = false;
				}
			}
		});

		return is_valid;
	});

	function update_callbacks()
	{
		/**
		 * Removes whole row
		 */
		$('.remove-row').on('click', function()
		{
			if($(this).hasClass('confirm-work-delete') && !confirm('<?= __('Deleting will delete the job record') ?>'))
			{
				return;
			}

			$(this).parent().parent().remove();
		});

		/**
		 * Hours validator
		 */
		$('input.amount').on('change keyup', function()
		{
			let val = $(this).val();

			val = floatval(val);

			if(!val)
			{

				return;
			}

			if(val > 100000)
			{
				val = 100000;
			}
			else if(val < 0)
			{
				val = 0;
			}

			$(this).val(val);
		});

		$('input.material-whisper').on("keyup", function()
		{
			current_whisper_input = this;
		});

		var apd_xhr = null;

		/**
		 * Material whisper
		 */
		$('input.material-whisper').autocomplete({
			source: function(request, response)
			{
				if (apd_xhr !== null)
					apd_xhr.abort();

				let value = $(current_whisper_input).val();

				apd_xhr = $.ajax({
					url: '<?php echo url_lang::base() ?>json/get_report_material',
					dataType: "json",
					data: "material="+encodeURIComponent(value),
					success: function( data ) {
						$('input.material-whisper').removeClass('ui-autocomplete-loading');
						if(!data)
						{
							return;
						}
						response( $.map(data, function ( item ) {
							// Check, if element is already in list
							let t = false;
							$('input.material-whisper').each(function()
							{
								let v = $(this).val();

								if(v == item.name)
								{
									t = true;
								}
							});

							if(t)
							{
								return null;
							}

							return {
								id: item.id,
								label: item.name,
								units: item.units,
								ean: item.ean,
								serial_number: item.serial_number,
								part_number: item.part_number,
								price: item.unit_price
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
			select: function( event, ui ) {
				let row = $(current_whisper_input).parent().parent();
				
				let units = $(row).find('[name^="material_units"]')[0];
				let ean = $(row).find('[name^="material_ean"]')[0];
				let serial = $(row).find('[name^="material_sn"]')[0];
				let pn = $(row).find('[name^="material_pn"]')[0];
				let amount = $(row).find('[name^="material_amount"]')[0];
				let price = $(row).find('[name^="material_price"]')[0];

				if(units)
				{
					$(units).val(ui.item.units);
				}

				if(ean)
				{
					$(ean).val(ui.item.ean);
				}

				if(serial)
				{
					$(serial).val(ui.item.serial_number);
				}

				if(amount)
				{
					$(amount).val(1);
				}

				if(price)
				{
					$(price).val(ui.item.price);
				}

				if(pn)
				{
					$(pn).val(ui.item.part_number);
				}

			}
		});
	}

	update_callbacks();

	/**
	 * Adds new worker line
	 */
	$('#report-add-worker').on('click', function()
	{
		let f_row = $('.report-work-row')[0];
		let clone = $(f_row).clone();
		let target = $(f_row).parent();

		// Remove add-row action button
		$(clone).find('.report-add-row').remove();
		$(clone).find('.remove-row').remove();
		$(clone).find('input').val(null);

		$(clone).find('select').removeAttr('disabled');

		// Change inputs names
		$(clone).find("input,select").each((index, el) => {
			let name = $(el).attr('name');
			$(el).attr('name', name.replace('existing_', ''));
		});

		let last_td = $(clone).find('td');
		last_td = last_td[last_td.length-1];

		// Add remove button
		let btn = document.createElement('label');
		btn.classList.add('remove-row');
		btn.innerHTML = '<img title="<?= __('Delete') ?>" src="/media/images/icons/ico_minus.gif">'

		$(last_td).append(btn);
		$(target).append(clone);

		update_callbacks();

		update_select_lists('select-worker');
	});

	
	/**
	 * Adds new worker line
	 */
	$('#report-add-material').on('click', function()
	{
		let f_row = $('.report-material-row')[0];
		let clone = $(f_row).clone();
		let target = $(f_row).parent();

		let last_td = $(clone).find('td');
		last_td = last_td[last_td.length-1];

		$(last_td).html(' ');

		// Add remove button
		let btn = document.createElement('label');
		btn.classList.add('remove-row');
		btn.innerHTML = '<img title="<?= __('Delete') ?>" src="/media/images/icons/ico_minus.gif">'

		$(last_td).append(btn);

		// Remove add-row action button
		$(clone).find('.report-add-row').remove();
		$(clone).find('input').val(null);

		$(target).append(clone);

		update_callbacks();
	});

});
