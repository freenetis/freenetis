<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="keywords" content="Freenetis" />
<meta name="description" content="Freenetis" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<title><?php echo  $title ?> | <?php echo $this->settings->get('title') ?></title>
<?php echo html::link('media/images/favicon_' . Settings::get('theme_color') . '.ico', 'shorcut icon', 'image/x-icon', FALSE); ?>
<?php echo html::stylesheet('media/css/customers.css', 'screen') ?>
</head>

<body class="customer-login">
<?php echo form::open(url_lang::base().'login/customer'.(isset($_GET['cookies_failed']) ? '?cookies_failed=true' : '')) ?>
	<div class="customer-login">
			<div class='customer-login-logo'>
				<img src="<?= url::base() . 'media/images/customers/menu/logo.png' ?>">
			</div>
			<h2 style="margin-bottom: 40px;"><?= __("Log in to customer section") ?></h2>
			<div class="customer-login-inputs">
				<div class='group'>
					<input autocomplete="new-pass" class="login-input" placeholder="<?= __("user name") . " / E-mail" ?>" type='text' name='username' maxlength="50" required>
					<span class='highlight'></span>
					<span class='bar'></span>
				</div>
				<div class='group'>
					<input class="login-input" placeholder="<?= __("password") ?>" type='password' name='password' maxlength="50" required>
					<span class='highlight'></span>
					<span class='bar'></span>
				</div>
			</div>
			<div class="login-alerts">
				<?php if (!empty($error)): ?><div id="error"><strong><?php echo $error ?></strong></div><?php endif; ?>
				<?php if (!empty($success)): ?><div id="success"><strong><?php echo $success ?></strong></div><?php endif; ?>
			</div>
			<div class="login-buttons">
				<button type="submit"><?= __("Log in") ?></button>
				<a href="#"><button class="blue" type="button"><?= __("Forgotten password") ?></button></a>
			</div>
	</div>
<?php echo  form::close() ?>

</body>
</html>
