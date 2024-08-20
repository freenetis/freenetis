<?php
/**
 * Action for speed groups
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var qos_ceil_changed = $("#qos_ceil").val() != "";

	$("#qos_ceil").live('change', function (){
		qos_ceil_changed = $(this).val() != "";
	});
	
	$("#speed_group_id").live('change', function (){
		
		if (!qos_ceil_changed && $(this).val())
		{
			$.getJSON('<?php echo url_lang::base() ?>/json/get_speed_group/', {speed_group_id: $(this).val()}, function (data)
			{
				$("#qos_ceil").val(data.ceil);
			});
		}
		
	});
	
	$("#speed_group_id").trigger('change');