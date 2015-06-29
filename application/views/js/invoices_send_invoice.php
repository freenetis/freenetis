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
