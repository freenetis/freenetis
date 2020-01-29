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
	
	// Change after loading if name is empty
	if($('#name').val() == '')
	{
		$('#member_id').change();
	}

        
        
	$('#state').change(function (){
			var id = $(this).val();
			var STATUS_NEW = <?= Ticket_Model::STATUS_NEW?>;
			var STATUS_PLANNED = <?= Ticket_Model::STATUS_PLANNED?>;
			var STATUS_IN_PROGRESS = <?= Ticket_Model::STATUS_IN_PROGRESS?>;
			var STATUS_DONE = <?= Ticket_Model::STATUS_DONE?>;

			if(id == 0)
			{
					$('.planned_date\\[\\]').hide();
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').hide();
					$('.priority').hide();
					$('.estimated_time').hide();
					$('.duration').hide();
			}
			else if(id == STATUS_NEW || id == STATUS_IN_PROGRESS)
			{
					$('.planned_date\\[\\]').hide();
					$('.done_date\\[\\]').hide();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.duration').show();
			}
			else if(id == STATUS_PLANNED)
			{
					$('.planned_date\\[\\]').show();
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
					$('.done_date\\[\\]').show();
					$('.upper_limit_date').show();
					$('.priority').show();
					$('.estimated_time').show();
					$('.duration').show();
			}

	}).change();