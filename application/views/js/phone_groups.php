<?php

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#type").live('change', function (){		
		var isTypePrivate = ($(this).val() == <?php echo Phone_group_Model::TYPE_PRIVATE ?>);
		
		$("#account_assignment_id, #order_id").parent().parent().toggle(isTypePrivate);
	});
	
	$("#type").trigger('change');