<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<meta name="format-detection" content="telephone=no" />
<title><?php echo strip_tags($title) ?> | <?php echo $this->settings->get('title') ?></title>
<?php echo html::link('media/images/favicon_' . Settings::get('theme_color') . '.ico', 'shorcut icon', 'image/x-icon', FALSE); ?>
<?php echo html::stylesheet('media/css/style.css', 'screen') ?>
<?php echo html::stylesheet('media/css/chat.css', 'screen') ?>
<?php echo html::stylesheet('media/css/forms.css', 'screen') ?>
<?php echo html::stylesheet('media/css/jquery.validate.password.css') ?>
<?php echo html::stylesheet('media/css/service_grid.css', 'screen') ?>
<?php echo html::stylesheet('media/css/jquery.jstree.css') ?>
<?php echo html::stylesheet('media/css/jquery-ui.css') ?>
<?php echo html::stylesheet('media/css/color_' . Settings::get('theme_color') . '.css', 'screen') ?>
<?php echo html::stylesheet('media/css/customers.css', 'screen') ?>
<?php echo html::script('media/js/jquery.min', FALSE) ?>
<?php echo html::script('media/js/jquery-ui.min', FALSE) ?>
<?php echo html::script('media/js/jquery.ui.datepicker-cs', FALSE) ?>
<?php echo html::script('media/js/jquery.validate.min', FALSE) ?>
<?php echo html::script('media/js/jquery.cookie.min', FALSE) ?>
<script type="text/javascript">//<!--
	// settings for jquery.validate.password
	var security_password_level = <?php echo Settings::get('security_password_level') ?>;
	var security_password_length = <?php echo Settings::get('security_password_length') ?>;
//--></script>
<?php echo html::script('media/js/jquery.validate.password', FALSE) ?>
<?php echo html::script('media/js/jquery.metadata', FALSE) ?>
<?php echo html::script('media/js/jquery.tablesorter', FALSE) ?>
<?php echo html::script('media/js/jquery.form.min', FALSE) ?>
<?php echo html::script('media/js/jquery.timer', FALSE) ?>
<?php echo html::script('media/js/jquery.autoresize', FALSE) ?>
<?php echo html::script('media/js/jquery.jstree.js', FALSE) ?>
<?php echo html::script('media/js/qrcode.js', FALSE) ?>

<script type="text/javascript" src="<?php echo url_lang::base() .'js/' . url_lang::current() .  server::query_string() ?>"></script>
</head>
<body class="customers">
	<div id='verify-overlay' class="verify-overlay">
		<div class="verify-overlay-close">X</div>
		<div class="verify-overlay-loader">
			<div id="loader"></div>
			<div id='loader-text'><?= __("Processing request") ?> ...</div>
		</div>
		<div class="verify-overlay-window">
			<div class="verify-overlay-title">
				<?= __("Request approvement") ?>
			</div>
			<div class="verify-overlay-text">
				<?= __("Please verify your request by copying the code from the SMS message.") ?>
			</div>
			<div class="verify-overlay-number">
				<?= __("The message with the code will be sent to the phone number") ?>: <label id="ver-number"></label>
			</div>
			<div class="verify-status" id="verify-status">
				<label id="verify-status-text"></label><label id="verify-status-time"></label>.
			</div>
			<div class="verify-overlay-inp">
				<input id="verify-overlay-input" type="text" placeholder="<?= __("SMS code") ?>">
				<button id="verify-overlay-button" class="disabled" type="button"><?= __("Send code") ?></button>
			</div>
			<div class="verify-error" id="verify-error">
				
			</div>
		</div>
	</div>
	<section class="main-customers">
		<section class="customer-menu">
			<div class="customer-logo">
				<img src="<?php echo url::base() ?>media/images/customers/menu/logo.png" alt="<?php echo __('Unartel') ?>" class=""/>
			</div>
			<div class="customer-menu-items">
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_OVERVIEW ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/overview<?= isset($active) && $active == Customers_Controller::S_OVERVIEW ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/overview"><?= __('Overview') ?></a>
					</div>
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_MY_SERVICES ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/services<?= isset($active) && $active == Customers_Controller::S_MY_SERVICES ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/my_services"><?= __('Services') ?></a>
					</div>
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_BILLING ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/invoice<?= isset($active) && $active == Customers_Controller::S_BILLING ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/billing"><?= __('Billing') ?></a>
					</div>
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_DOCS ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/document<?= isset($active) && $active == Customers_Controller::S_DOCS ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/docs"><?= __('Documents') ?></a>
					</div>
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_REQUEST ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/support<?= isset($active) && $active == Customers_Controller::S_REQUEST ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/requests"><?= __('Requests') ?></a>
					</div>
					<div class="customer-menu-item <?= isset($active) && $active == Customers_Controller::S_SETTINGS ? 'menu-item-active' : '' ?>">
						<img src="<?php echo url::base() ?>media/images/customers/menu/settings<?= isset($active) && $active == Customers_Controller::S_SETTINGS ? '_active' : '' ?>.png">
						<a href="<?= url::base() ?>customers/settings"><?= __('Settings') ?></a>
					</div>
					<div class="customer-menu-item">
						<img src="<?php echo url::base() ?>media/images/customers/menu/log_out.png">
						<a href="<?= url::base() ?>login/logout"><?= __('Log out') ?></a>
					</div>
			</div>
		</section>
		<div>
			<section class="customer-detail">
				<div>
					<div class="customer-detail-name">
						<?= $this->session->get('customer_name') ?>
					</div>
					<div class="customer-detail-address">	
						<?= $this->session->get('member_address') ?>
					</div>
					<br/>
					<table class="customer-detail-table">
							<tr>
								<th><?= __('Customer number') . ":" ?></th>
								<td><?= $this->session->get('member_id') ?></td>
							</tr>
					</table>
				</div>
			</section>
			<section class="customer-content">
				<?php echo status::render() ?>
				<?php if (isset($breadcrumbs)): ?>
					<span class="customer-breadcrumbs"><?php echo $breadcrumbs ?></span>
				<?php endif ?>
				<?php if(isset($error_page) && !$error_page) : ?>
				<div class="customer-content-title">
					<?= $title ?>
				</div>
				<?php endif ?>
				<?php if (isset($links)): ?>
					<span class="customer-links"><?php echo implode(' | ', $links) ?></span>
				<?php endif ?>
				<?= $content ?>
				<?= isset($feedback) ? $feedback : '' ?>
			</section>
		</div>
	</section>
	<footer>
		<div class="footer-info-1">
			<div class="footer-title"><?= __("Contact") ?></div>
			<div footer-content>
				<ul class="footer-ul">
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/office.png"> UnArtel s.r.o.</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/location.png"> Dlouhá 300, Slavičín, 763 21</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/phone.png"> +420 774 720 196</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/email.png"> info@unartel.cz</li>
				</ul>
			</div>
		</div>
		<div class="footer-info-2">
			<div class="footer-title">Otevírací doba</div>
			<div footer-content>
				<ul class="footer-ul">
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/schedule.png"> Po: 8:00 - 17:00</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/schedule.png"> Ut: 8:00 - 16:00</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/schedule.png"> St: 8:00 - 17:00</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/schedule.png"> Ct: 8:00 - 16:00</li>
					<li><img src="<?php echo url::base() ?>media/images/customers/footer/schedule.png"> Pa: 8:00 - 14:30</li>
				</ul>
			</div>
		</div>
		<div style="width: 120px">

		</div>
	</footer>
</body>
</html>
