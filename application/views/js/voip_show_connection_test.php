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
			$.getJSON('<?php echo url_lang::base() ?>json/get_voip_providers', 
				function( providers ) 
				{
					$.each(providers, 
						function(key, val)
						{
							$.get('<?php echo url_lang::base() ?>voip/print_providers_status/' + key,
								function(str)
								{
								  $('#' + val + '_status').html(str);
								}
							 );
						}
					);
				}
			);
		}
	);
