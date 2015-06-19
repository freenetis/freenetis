<?php
/**
 * Shows/hides voip password when the link is clicked
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

$(document).ready(function(){
	$('#voip_password_span').addClass('dispNone');
	$('#fake_voip_password_span').removeClass('dispNone');
	$('#show_voip_password_link').removeClass('dispNone');
});

$('#show_voip_password_link').click(function(){
	if ($('#voip_password_span').hasClass('dispNone'))
	{
		$('#show_voip_password_link').text('<?php echo __('Hide') ?>');
		$('#voip_password_span').removeClass('dispNone');
		$('#fake_voip_password_span').addClass('dispNone');
	}
	else
	{
		$('#show_voip_password_link').text('<?php echo __('Show') ?>');
		$('#voip_password_span').addClass('dispNone');
		$('#fake_voip_password_span').removeClass('dispNone');
	}	
});