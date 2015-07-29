<?php
/**
 * Fees add/edit javascript view.
 * Toggles visibility of inputs for internet type
 * 
 * @author David Raska
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$('#type_id').live('change keyup', function(){
		var par = $(this).parent().parent().parent();

		if ($(this).val() == <?php echo $internet_enum; ?>)
		{
			par.find("th.cto_connection_type").addClass('label_required');
			par.find("#cto_connection_type").addClass('required');
			par.find("#cto_connection_type").parent().parent().show();

			par.find("th.speedclass_id").addClass('label_required');
			par.find("#speedclass_id").addClass('required');
			par.find("#speedclass_id").parent().parent().show();
		}
		else
		{
			par.find("th.cto_connection_type").removeClass('label_required');
			par.find("#cto_connection_type").removeClass('required');
			par.find("#cto_connection_type").parent().parent().hide();

			par.find("th.speedclass_id").removeClass('label_required');
			par.find("#speedclass_id").removeClass('required');
			par.find("#speedclass_id").parent().parent().hide();
		}
	}).change();