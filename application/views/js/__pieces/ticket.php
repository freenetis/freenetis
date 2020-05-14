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
                        
		});
                
	});

        
        
	$('#state').change(function (){
			var id = $(this).val();
			var STATUS_NEW = <?= Ticket_Model::STATE_NEW?>;
			var STATUS_PLANNED = <?= Ticket_Model::STATE_PLANNED?>;
			var STATUS_IN_PROGRESS = <?= Ticket_Model::STATE_IN_PROGRESS?>;
			var STATUS_DONE = <?= Ticket_Model::STATE_DONE?>;
			
			// Get planned time
			var d = new Date();
			var min = d.getMinutes() > 30;
			var planned_date = min ? (d.getHours()+1) + ":00" : d.getHours() + ":30";

			if(id == 0)
			{
					$('.planned_date\\[\\]').hide();
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').hide();
					$('.priority').hide();
					$('.estimated_time').hide();
					$('.duration').hide();
			}
			else if(id == STATUS_NEW)
			{
					$('.planned_date\\[\\]').hide();
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.duration').show();
			}
			else if(id == STATUS_IN_PROGRESS)
			{
					$('.planned_date\\[\\]').show();
					//Change planned time to current
					$('.planned_date\\[\\]').children()[2].value = date('H:i');
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.duration').show();
			}
			else if(id == STATUS_PLANNED)
			{
					$('.planned_date\\[\\]').show();
					//Change planned time to current
					$('.planned_date\\[\\]').children()[2].value = planned_date;
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.duration').show();
			}
			else if(id == STATUS_DONE)
			{
					$('.planned_date\\[\\]').hide();
					$('.done_date\\[\\]').show();
					$('.upper_limit_date').hide();
					$('.priority').hide();
					$('.duration').show();
			}
			else
			{
					$('.planned_date\\[\\]').show();
					//Change planned time to current
					$('.planned_date\\[\\]').children()[2].value = planned_date;
					$('.done_date\\[\\]').show();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.estimated_time').show();
					$('.duration').show();
			}

	}).change();

	$('#add_attachment').live('change', add_attachment);

	function add_attachment () 
	{
		var obj = $('#add_attachment');

		var required = 
		[
			'attachment_name',
			'file'
		];


		if($(obj).is(':checked'))
		{	
			console.log('checked');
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
		
	};

	$('#add_attachment').trigger('change');
