<?php
/**
 * Javacript for assignment of unknown number to phone groups
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var phone_group_changed = false;
	var user_changed = false;
	
	$("#phone_group_id").live('change', function (){
		var phone_group_id = $(this).val();
		var user_id = $("#user_id").val();
		
		phone_group_changed = true;
		
		if (phone_group_id && (!user_id || !user_changed))
		{
			$.getJSON('<?php echo url_lang::base() ?>/json/get_main_user_by_phone_group_id/', {phone_group_id: phone_group_id}, function (user)
			{
				user_changed = false;
				
				$("#user_id").val(user.id);
			});
		}
	});
	
	$("#user_id").live('change', function (){
		var user_id = $(this).val();
		var phone_group_id = $("#phone_group_id").val();
		
		user_changed = true;
		
		if (user_id && (!phone_group_id || !phone_group_changed))
		{
			$.getJSON('<?php echo url_lang::base() ?>/json/get_phone_group_by_user_id/', {user_id: user_id}, function (phone_group)
			{
				phone_group_changed = false;
				
				$("#phone_group_id").val(phone_group.id);
			});
		}
	});