<?php
/**
 * SMS message add/edit JS.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#type").live('change', function (){		
		$.getJSON("<?php echo url_lang::base() ?>json/get_sms_states/", {type: $(this).val()}, function (data){
			
			var first_option = $("#state").children("option:first").clone();
			
			$("#state").html("");
			
			$("#state").append(first_option);
			
			for (i in data)
			{
				$("#state").append("<option value="+data[i].id+">"+data[i].name+"</option>")
			}
		});
	});