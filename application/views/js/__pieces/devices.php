<?php
/**
 * Device javascript view.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type='text/javascript'><?php endif

?>

	/**
	 * Update address point with user address
	 * 
	 * @author Michal Kliment
	 * @return void
	*/
	$("#user_id").live('change', function (){
		if (confirm("<?php echo __('Do you want to update address with user address') ?>?"))
		{
			load_address_point({'user_id': $(this).val()});
		}
	});