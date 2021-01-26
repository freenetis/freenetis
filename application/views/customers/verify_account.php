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
<?php echo html::script('media/js/jquery.min', FALSE) ?>
<?php echo html::script('media/js/jquery-ui.min', FALSE) ?>
<?php echo html::script('media/js/jquery.ui.datepicker-cs', FALSE) ?>
<?php echo html::script('media/js/jquery.validate.min', FALSE) ?>
<?php echo html::script('media/js/jquery.cookie.min', FALSE) ?>
<?php echo html::script('media/js/jquery.validate.password', FALSE) ?>
<?php echo html::script('media/js/jquery.metadata', FALSE) ?>
<?php echo html::script('media/js/jquery.tablesorter', FALSE) ?>
<?php echo html::script('media/js/jquery.form.min', FALSE) ?>
<?php echo html::script('media/js/jquery.timer', FALSE) ?>
<?php echo html::script('media/js/jquery.autoresize', FALSE) ?>
<?php echo html::script('media/js/jquery.jstree.js', FALSE) ?>
</head>

<body class="customer-login">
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
<?php echo form::open(url_lang::base().'customers/verify_account', array('id' => 'verify_request', "data-context" => "verify_account")) ?>
	<div class="customer-verify">
			<div class='customer-login-logo'>
				<img src="<?= url::base() . 'media/images/customers/menu/logo.png' ?>">
			</div>
			<div class='verify-info'>
				Před prvním přihlášením potřebujeme ověřit některé vaše údaje
			</div>
			<div class="verify-content">
				<div class="verify-title">
					<?= __("Personal info") ?>: *
				</div>
				<table>
					<tr>
						<th><?= __("Name and surname") ?> <br/> (<?= __("Company") ?>)</th>
						<td><?= $customer->name?></td>
					</tr>
					<tr>
						<th><?= __("Address") ?></th>
						<td><?= $customer->member->address_point->to_str() ?></td>
					</tr>
				</table>
				<div class="verify-title">
					<?= ucfirst(__('Email address')) ?>: **
				</div>
				<?php foreach($emails as $i => $e) : ?>
					<input class="verify-check" type="radio" name="email" value="<?= $e ?>" id="email-<?= $i ?>" required checked>
					<label class="for-verify-check" for="email-<?= $i ?>">
						<?= $e ?>
					</label>
				<?php endforeach ?>
				<div class="verify-title">
					<?= __('Phone number') ?>: ***
				</div>
				<?php foreach($phones as $i => $p) : ?>
					<input class="verify-check" type="radio" name="phone" value="<?= $p ?>" id="phone-<?= $i ?>" required checked>
					<label class="for-verify-check" for="phone-<?= $i ?>">
						<?= $p ?>
					</label>
				<?php endforeach ?>
				<div class="verify-exp">
					<p>* Pokud naleznete některé neplatné údaje, kontaktujte naši zákaznickou podporu.</p>
					<p>** Emailová adresa bude využívána ke komunikaci spojené se zákaznickou samoobsluhou.</p>
					<p>*** Telefonní číslo bude využíváno k potvrzování vašich požadavků v zákaznické samoobsluze.</p>
				</div>
				<button type="submit">Potvrdit</button>
			</div>
		</div>
<?php echo  form::close() ?>
<script type="text/javascript" src="<?php echo url_lang::base() .'js/' . url_lang::current() .  server::query_string() ?>"></script>

</body>
</html>
