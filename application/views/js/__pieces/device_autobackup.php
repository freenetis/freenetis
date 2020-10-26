<?php
/**
 * 
 * @author Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif
?>
	var select = $('#config_type').parent().parent();


	$('#autobackup_enabled').change(function()
	{
		if($(this).is(':checked')) {
			if($('#login').val() == '' || $('#login_password').val() == '')
			{
				$(select).hide();
				$(this).prop('checked', false);
				alert('<?php echo __('Login and password must be filled in.') ?>');
				return;
			}

			$(select).show();
		}else
		{
			$(select).hide();
		}
	});

	if($('#autobackup_enabled').is(':checked')){
		$(select).show();
	}
	else
	{
		$(select).hide();
	}