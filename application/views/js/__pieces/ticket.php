	<?php
/**
 * Ticket information javascript view.
 * Autofill contact information in ticket form.
 *  
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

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

	$('#state').live("change", function (){
			var id = $(this).val();
			var STATUS_NEW = <?= Ticket_Model::STATE_NEW?>;
			var STATUS_PLANNED = <?= Ticket_Model::STATE_PLANNED?>;
			var STATUS_AGREED = <?= Ticket_Model::STATE_AGREED?>;
			var STATUS_IN_PROGRESS = <?= Ticket_Model::STATE_IN_PROGRESS?>;
			var STATUS_DONE = <?= Ticket_Model::STATE_DONE?>;
			var STATUS_FOR_INVOICING = <?= Ticket_Model::STATE_FOR_INVOICING?>;
			var STATUS_MAKE_CONTRACT = <?= Ticket_Model::STATE_MAKE_CONTRACT?>;
			
			// Get planned time
			var d = new Date();
			var min = d.getMinutes() > 30;
			var planned_date = min ? (d.getHours()+1) + ":00" : d.getHours() + ":30";

		var required = 
		[
			'attachment_name_change_state',
			'file_change_state'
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.agreed_date\\[\\]').show();
			$('.done_date\\[\\]').hide();
			$('.priority').show();
			$('.duration').show();
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			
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
			$('.add_attachment_change_state').show();
			$('.attachment_name_change_state').show();
			$('.attachment_comment_change_state').show();
			$('.file_change_state').show();
			$('#attachment_name_change_state').show();
			$('#attachment_comment_change_state').show();
			$('#file_change_state').show();
			$('#add_attachment_change_state').trigger('change');

			$(required).each(function(i, val) {
				$('th.' + val).addClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).addClass('required');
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
			$('.add_attachment_change_state').show();
			$('.attachment_name_change_state').show();
			$('.attachment_comment_change_state').show();
			$('.file_change_state').show();
			$('#attachment_name_change_state').show();
			$('#attachment_comment_change_state').show();
			$('#file_change_state').show();
			$('#add_attachment_change_state').trigger('change');

			$(required).each(function(i, val) {
				$('th.' + val).addClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).addClass('required');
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
			$('.add_attachment_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('.file_change_state').hide();
			$('#attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('#file_change_state').hide();

			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
	}).change();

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

	$('#add_attachment_change_state').live('change', function () 
	{
		var obj = $('#add_attachment_change_state');

		var required = 
		[
			'attachment_name',
			'file'
		];


		if($(obj).is(':checked'))
		{	
			$('#attachment_name_change_state').val(Date.now());
			$('#attachment_name_change_state').show();
			$('.attachment_name_change_state').show();
			$('#attachment_comment_change_state').show();
			$('.attachment_comment_change_state').show();
			$('#file_change_state').show();
			$('.file_change_state').show();

			$(required).each(function(i, val) {
				$('th.' + val).addClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).addClass('required');
			});
		}
		else
		{
			$('#attachment_name_change_state').hide();
			$('.attachment_name_change_state').hide();
			$('#attachment_comment_change_state').hide();
			$('.attachment_comment_change_state').hide();
			$('#file_change_state').hide();
			$('.file_change_state').hide();
			$(required).each(function(i, val) {
				$('th.' + val).removeClass('label_required');
				var inp = $('td.' + val).children()[0];
				$(inp).removeClass('required');
			});
		}
	}).change();

	$('#add_attachment').trigger('change');
	$('#add_attachment_change_state').trigger('change');
	