<?php
/**
 * Google API javascript view.
 * 
 * @author Jakub Juračka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#auth_token").parent().append('<img id="auth-token-button" src="<?php echo url::base() ?>media/images/icons/download.png" title="<?php echo __('Get token') ?>">');
	
	/**
	 * Function for redirection to auth page for GOOGLE API authorization
	 * 
	 * @author Jakub Juračka
	 */
	$("#auth-token-button").click(function()
	{
		$.getJSON('<?php echo url_lang::base() ?>/json/get_google_auth_url/',{}, function (data)
		{
			window.open(data.url);
		});
	})