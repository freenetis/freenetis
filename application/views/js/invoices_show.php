<?php
/**
 * Hides fields in invoice show form
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var invoice_details_opened = false;
	var invoice_payment_info_opened = false;
	
	$('.invoice_details').hide();
	$('#invoice_details_button_link').attr('href', 'javascript:;');
	
	$('.invoice_payment_info').hide();
	$('#invoice_payment_info_button_link').attr('href', 'javascript:;');


	$('#invoice_details_button_link').click(function(e)
	{
		if (invoice_details_opened)
		{
			$('.invoice_details').hide();
			$('#invoice_details_button_link').find('img').attr('src', '<?php echo url::base() ?>media/images/icons/downarrow.png');
			invoice_details_opened = false;
		}
		else
		{
			$('.invoice_details').show();
			$('#invoice_details_button_link').find('img').attr('src', '<?php echo url::base() ?>media/images/icons/uparrow.png');
			invoice_details_opened = true;
		}
	});

	$('#invoice_payment_info_button_link').click(function(e)
	{
		if (invoice_payment_info_opened)
		{
			$('.invoice_payment_info').hide();
			$('#invoice_payment_info_button_link').find('img').attr('src', '<?php echo url::base() ?>media/images/icons/downarrow.png');
			invoice_payment_info_opened = false;
		}
		else
		{
			$('.invoice_payment_info').show();
			$('#invoice_payment_info_button_link').find('img').attr('src', '<?php echo url::base() ?>media/images/icons/uparrow.png');
			invoice_payment_info_opened = true;
		}
	});