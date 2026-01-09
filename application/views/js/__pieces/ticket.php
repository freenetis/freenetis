<?php
/**
 * Ticket information javascript view.
 * Autofill contact information in ticket form.
 *  
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif
?>

$( document ).ready(function() 
{
	$('#member_id').change(function (){
		var val = $(this).val();
				
		if(val == 0)
		{       
			return;
		}
		
		var param = {id: val};
		
		$.getJSON('<?php echo url_lang::base() ?>/json/get_member_detail/', param, function (data)
		{
			$('#name').val(data.name);
			$('#town_id').val(data.town_id);
			$('#town_id').trigger('change');
			$('#quarter').val(data.quarter);
			$('#zip_code').val(data.zip_code);
			$('#street_id').val(data.street_id);
			$('#street_number').val(data.street_number);
			$('#phone').val(data.phones[0] ? data.phones[0] : "");
			$('#email').val(data.emails[0] ? data.emails[0] : "");

			if($('#simple_address'))
			{
				var s = data.street ? data.street : data.quarter;

				// Not set street and quarter
				if(!s)
				{
					s = data.town + " " + data.street_number;
				}
				else
				{
					s += " " + data.street_number + ", " + data.town;
				}

				$('#simple_address').val(s);

				// Add start autocomplete
				$('#simple_address').autocomplete("search");
			}
		});
	});

	$('#notify_users_enabled').live('change', function () {
		var obj = $('#notify_users_enabled');

		if(obj.is(':checked'))
		{
			$('.notify_users').show();
			$('.notify_agreed_date').show();
			$('.notify_minutes').show();
			$('.notify_hours').show();
			$('.notify_days').show();
		}
		else
		{
			$('.notify_users').hide();
			$('.notify_agreed_date').hide();
			$('.notify_minutes').hide();
			$('.notify_hours').hide();
			$('.notify_days').hide();
		}
	});

	$('#notify_users_enabled').trigger('change');

	$('#state').live("change", function ()
	{
		var id = $(this).val();
		var STATUS_NEW = <?= Ticket_Model::STATE_NEW?>;
		var STATUS_PLANNED = <?= Ticket_Model::STATE_PLANNED?>;
		var STATUS_AGREED = <?= Ticket_Model::STATE_AGREED?>;
		var STATUS_IN_PROGRESS = <?= Ticket_Model::STATE_IN_PROGRESS?>;
		var STATUS_WAITING = <?= Ticket_Model::STATE_WAITING?>;
		var STATUS_DONE = <?= Ticket_Model::STATE_DONE?>;
		var STATUS_FOR_INVOICING = <?= Ticket_Model::STATE_FOR_INVOICING?>;
		var STATUS_MAKE_CONTRACT = <?= Ticket_Model::STATE_MAKE_CONTRACT?>;
		
		// Get planned time
		var d = new Date();
		var min = d.getMinutes() > 30;
		var planned_date = min ? (d.getHours()+1) + ":00" : d.getHours() + ":30";

		var required = 
		[
			'attachment_name',
			'file'
		];

		if(id == 0)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').hide();
			$('.priority').hide();
			$('.estimated_time').hide();
			$('.duration').hide();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_NEW)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').hide();
			$('.priority').show();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_PLANNED)
		{
			$('.planned_date_start').show();
			$('.planned_date_end').show();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').hide();
			$('.priority').show();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_AGREED)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').show();
			$('.done_date\\[\\]').hide();
			$('.priority').show();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').show();
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_IN_PROGRESS)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').hide();
			$('.priority').show();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_DONE)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').show();
			$('.priority').hide();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_WAITING)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').hide();
			$('.waiting_date_end').show();
			$('.priority').hide();
			$('.duration').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);

			var vd = $('#waiting_date_end');

			if(!$(vd).val())
			{
				$(vd).val('<?= Ticket_Model::get_default_waiting_end_date() ?>')
			}
			
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_FOR_INVOICING)
		{
				
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').show();
			$('.priority').hide();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').show();
			$('.attachment_name_change_state').show();
			$('.attachment_comment_change_state').show();
			$('.file_change_state').show();
			$('#attachment_name_change_state').show();
			$('#attachment_comment_change_state').show();
			$('#file_change_state').show();
			$('#add_attachment_change_state').trigger('change');
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);

			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else if(id == STATUS_MAKE_CONTRACT)
		{
			$('.planned_date_start').hide();
			$('.planned_date_end').hide();
			$('.agreed_date\\[\\]').hide();
			$('.done_date\\[\\]').show();
			$('.priority').hide();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').show();
			$('.attachment_name_change_state').show();
			$('.attachment_comment_change_state').show();
			$('.file_change_state').show();
			$('#attachment_name_change_state').show();
			$('#attachment_comment_change_state').show();
			$('#file_change_state').show();
			$('#add_attachment_change_state').trigger('change');
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);

			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
		else
		{
			$('.planned_date\\[\\]').show();
			//Change planned time to current
			$('.done_date\\[\\]').show();
			$('.upper_limit_date').show();
			$('.priority').show();
			$('.estimated_time').show();
			$('.duration').show();
			$('.waiting_date_end').hide();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.notify_users_enabled').hide();
			$('#notify_users_enabled').prop('checked', false);

			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
	}).change();


	$('#notify_minutes_enabled').live('change', function () {
		var obj = $('#notify_minutes_enabled');
		if($(obj).is(':checked'))
			$('#notify_minutes').attr('disabled', false);
		else
			$('#notify_minutes').attr('disabled', true);
	})
	$('#notify_minutes_enabled').trigger('change');
	$('#notify_minutes').live('change', function() {
		var obj = $('#notify_minutes');
		var new_v = Math.abs(parseInt($(obj).val()));
		$(obj).val(new_v % 60 == 0 ? 1 : new_v);
	})

	$('#notify_hours_enabled').live('change', function () {
		var obj = $('#notify_hours_enabled');
		if($(obj).is(':checked'))
			$('#notify_hours').attr('disabled', false);
		else
			$('#notify_hours').attr('disabled', true);
	})
	$('#notify_hours_enabled').trigger('change');
	$('#notify_hours').live('change', function() {
		var obj = $('#notify_hours');
		var new_v = Math.abs(parseInt($(obj).val()));
		$(obj).val(new_v % 24 == 0 ? 1 : new_v);
	})

	$('#notify_days_enabled').live('change', function () {
		var obj = $('#notify_days_enabled');
		if($(obj).is(':checked'))
			$('#notify_days').attr('disabled', false);
		else
			$('#notify_days').attr('disabled', true);
	})
	$('#notify_days_enabled').trigger('change');
	$('#notify_days').live('change', function() {
		var obj = $('#notify_days');
		var new_v = Math.abs(parseInt($(obj).val()));
		$(obj).val(new_v);
	})


	$('#add_attachment').live('change', function () 
	{
		var obj = $('#add_attachment');

		var required = 
		[
			'attachment_name',
			'file'
		];

		if($(obj).is(':checked'))
		{	
			$('#attachment_name').val(Date.now());
			$('#attachment_name').show();
			$('.attachment_name').show();
			$('#attachment_comment').show();
			$('.attachment_comment').show();
			$('#file').show();
			$('.file').show();

			$(required).each(function(i, val) {
				$('th.' + val).addClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).addClass('required');
			});

		}
		else
		{
			$('#attachment_name').hide();
			$('.attachment_name').hide();
			$('#attachment_comment').hide();
			$('.attachment_comment').hide();
			$('#file').hide();
			$('.file').hide();
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
	}).change();


	$('#add_attachment').trigger('change');


	/**
	 * Sleep function
	 */
	function sleep(ms) {
		return new Promise(resolve => setTimeout(resolve, ms));
	}

	var current_whisper_input = null;

	// Frontend validation of form before submiting
	$('#ticket_state_change_form').submit(function()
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

		return is_valid;
	});

	function update_callbacks()
	{
		$('#report-add-worker').off('click');

		/**
		 * Removes whole row
		 */
		$('.remove-row').on('click', function()
		{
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

			if(val < 0)
			{
				val = 0;
			}

			$(this).val(val);
		});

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
			$(clone).find('input').not('.date').val(null);

			let last_td = $(clone).find('td');
			last_td = last_td[last_td.length-1];

			// Add remove button
			let btn = document.createElement('label');
			btn.classList.add('remove-row');
			btn.innerHTML = '<img title="<?= __('Delete') ?>" src="/media/images/icons/ico_minus.gif">'

			$(last_td).append(btn);
			$(target).append(clone);

			update_callbacks();
		});

	}

	update_callbacks();
});
