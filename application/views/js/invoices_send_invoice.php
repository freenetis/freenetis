<?php
/**
 * Invoice sending JS.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("button#send").live('click', function (e){
		
		if (!confirm('<?php echo __('Do you really want to send invoice') ?>?'))
		{
			e.preventDefault();
		}
	});

	$("button#skip").live('click', function (e){

		if (!confirm('<?php echo __('Do you really want to skip invoice') ?>?'))
		{
			e.preventDefault();
		}
	});

	$('#loading-overlay').show();
	invoice_id = $('#invoice_id').val();
	$.ajax({
		async: false,
		type: 'POST',
		url: '<?php echo url::base()?>invoices/show/'+invoice_id+'?noredirect=1',
		success: function (data)
		{
			if (data.length)
			{
				var $content = $(data).find('#content-padd');

				// remove breadcrumbs and h2
				$($content).children('.breadcrumbs, .status-message, .action_logs').remove();

				// remove br only from beginning
				while (true)
				{
					if (!$($content).children(':first').is('br'))
						break;

					$($content).children(':first').remove();
				}

				$("#invoice_detail").html($content);
				$('#loading-overlay').hide();
			}
			else
			{

			}
		}
	});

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
