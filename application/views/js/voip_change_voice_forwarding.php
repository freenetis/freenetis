<?php
/**
 * Voip javascript view.
 * Loads options for dropdowns, shows/hides inputs
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	$('#type_permanent').change(function ()
	{	
		if($(this).val() == <?php echo Voip_sip_Model::FWD_OFF?> ||
			$(this).val() == <?php echo Voip_sip_Model::FWD_VOICEMAIL?>)
			$('th.num_permanent').parent().hide();
		else
			$('th.num_permanent').parent().show();
	}).change();
	
	$('#type_unreachable').change(function ()
	{	
		if($(this).val() == <?php echo Voip_sip_Model::FWD_OFF?>)
		{
			$('th.delay').parent().hide();
			$('th.num_unreachable').parent().hide();
		}
		else if ($(this).val() == <?php echo Voip_sip_Model::FWD_VOICEMAIL?>)
		{
			$('th.delay').parent().show();
			$('th.num_unreachable').parent().hide();
		}
		else
		{
			$('th.delay').parent().show();
			$('th.num_unreachable').parent().show();
		}
	}).change();
	
	$('#type_busy').change(function ()
	{	
		if($(this).val() == <?php echo Voip_sip_Model::FWD_OFF?> ||
			$(this).val() == <?php echo Voip_sip_Model::FWD_VOICEMAIL?>)
			$('th.num_busy').parent().hide();
		else
			$('th.num_busy').parent().show();
	}).change();