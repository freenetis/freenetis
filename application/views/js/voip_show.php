<?php
/**
 * Shows status of VoIP driver
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	$( document ).ready(
		function() 
		{
			$('#voip-show-grid').find('th').eq(1).after('<th><?php echo __('Status') ?></th>');
			
			$('#voip-show-grid').find('tr').each(
				function()
				{
					$(this).find('td').eq(1).after('<td><?php echo __('Loading') . '...' ?></td>');
				}
			);

			$('#voip-show-grid').find('tr').each(
				function()
				{
					var number = $(this).find('td').eq(0).html();
					var cell = $(this).find('td').eq(2);
					
					$.get('<?php echo url_lang::base() ?>voip/print_status_for_number/' + number,
						function(str)
						{
							cell.html(str);
						}
					);
				}
			);
		}
	);