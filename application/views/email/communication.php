<h2><?= $headline ?></h2>

<br />

<div class="hidden_html_input">
	<?= $form ?>
</div>

<div class="email_communicator">
	<div>
		<h2><?= __("Inbox") ?></h2>
		<div class="ec_list">
			<?php foreach($messages as $m) : ?>
				<div class="ec_list_item" onclick="show_item('<?= $m->id ?>', this)">
					<div>
						<?php if($m->sent) : ?>
						<?php echo html::image(["src" => "media/images/icons/email_support.png"]) ?>
						<?php else : ?>
						<?php echo html::image(["src" => "media/images/icons/email_customer.png"]) ?>
						<?php endif ?>
					</div>
					<div>
						<div><?= $m->from_name ?></div>
						<div><?= $m->subject ?></div>
						<div><?= callback::limited_text($m, 'body', ['limit' => 25]) ?></div>
					</div>
					<div>
						<?= date('H:i:s', strtotime($m->create_date)) ?><br/>
						<?= date('d.m.Y', strtotime($m->create_date)) ?>
					</div>
				</div>
			<?php endforeach ?>
		</div>
	</div>
	<div class="ec_detail">
		<?php foreach($messages as $m) : ?>
			<div class="ec_d_" id="ec_d_<?= $m->id ?>">
				<div class="ec_d_buttons">
					<?php if($m->from != Settings::get('imap_email') && Settings::get('imap_enabled') && Settings::get('imap_reply_enabled')) : ?>
					<button data-id="<?= $m->id ?>" class="submit reply_btn"><?= __("Reply") ?></button>
					<?php endif ?>
				</div>
				<div class="ec_d_header">
					<div class="ec_d_subject">
						<?= __("Subject") ?>: <?= $m->subject ?>
					</div>
					<div class="ec_d_multiple">
						<?php if($m->sent) : ?>
						<?php echo html::image(["src" => "media/images/icons/email_support.png"]) ?>
						<?php else : ?>
						<?php echo html::image(["src" => "media/images/icons/email_customer.png"]) ?>
						<?php endif ?>
						<div>
							<div class="ec_d_from">
								<?= $m->from ?>
							</div>
							<div class="ec_d_datetime">
								<?= date('H:i:s d.m.Y', strtotime($m->create_date)) ?>
							</div>
						</div>
					</div>
					<div class="ec_d_to">
						<b><?= __("To") ?>:</b> <?= $m->to ?>
					</div>
					<div class="ec_d_attachments">
						<h3><?= count($attachments[$m->id]) ? __('Attachments') : __("No attachment") ?></h3>
						<?php foreach($attachments[$m->id] as $a) : ?>
							<div> <?= html::anchor(url_lang::base() . "files/get/" . $a->id, $a->name, ['target' => '__blank']) ?></div>
						<?php endforeach ?>
					</div>
				</div>
				<div class="ec_d_body">
					<?= html::purify($m->body) ?>
				</div>
			</div>
		<?php endforeach ?>
	</div>
</div>

<?php echo html::script('media/js/tinymce/tiny_mce', FALSE) ?>

<script>
	function show_item(id, parent)
	{
		// Hide all messages
		$('.ec_d_').hide();
		$('.ec_list_item').each(function(i, el){$(el).removeClass("ec_list_item_active")});
		// Show item
		$('#ec_d_'+id).show();
		$(parent).addClass("ec_list_item_active");
	}

	$(document).ready(function(){
		var template_area = $('#email_content').parent().clone();

		$('#email_content').remove();

		var e = $('.ec_list_item')[0];
		$(e).trigger('click');

		// Reply button function
		$('.reply_btn').on('click', async function()
		{
			$('.form_detail').remove();

			var area = $(template_area).clone();
			msg_id = $(this).data('id');
			msg_detail = null;

			// Get message detail
			$.ajax({
				url: '<?php echo url_lang::base() ?>/json/get_email_detail',
				dataType: 'json',
				async: false,
				data: {'id': msg_id},
				success: function(data)
				{
					msg_detail = data;
				}
			})

			if(msg_detail == null)
			{
				alert('<?= __('Message not found.') ?>');
				return;
			}

			// Hide all messages details
			$('.ec_d_').hide();

			// Make response form
			var form = $('.hidden_html_input form.form').clone();
			$(form).html('');

			patt = 'email/reply/';
			t = $(form).attr('action');
			ind = t.indexOf(patt);

			if(!ind)
			{
				conole.log("invalid form action parameter");
				return;
			}

			t = t.substring(0, ind + patt.length) + msg_id + t.substring(ind + patt.length);

			$(form).attr('action', t);

			var d = $('.ec_d_')[0];
			var detail = $(d).clone();

			$(detail).addClass('form_detail');

			$(area).find('textarea').html('<br/><br/><br/>' + msg_detail.respond_body);

			// Clear detail
			$(detail).find('.ec_d_buttons').html('<button class="submit cancel"><?= __("Cancel") ?></button>');
			$(detail).find('.ec_d_subject').html('<?= __("Subject") ?>: ' + "Re: " + msg_detail.subject + '<input hidden name="subject" value="Re: ' + msg_detail.subject + '">');
			$(detail).find('.ec_d_from').html('<?= Settings::get('title') ?>: <?= Settings::get('imap_email') ?>');
			$(detail).find('.ec_d_to').html('<?= __("To") ?>: ' + msg_detail.from);
			// $(detail).find('.ec_d_attachments').html('<h3><?= __("Attachment") ?>:</h3> <input type="file" name="attachment">');
			$(detail).find('.ec_d_attachments').html("");
			$(detail).find('.ec_d_body').html($(area).html());

			// Submit button
			var btn = document.createElement('button');
			$(btn).addClass('submit');
			$(btn).html('<?= __('Send') ?>');
			$(btn).css('margin-left', '5px');

			$(detail).find('.ec_d_buttons').append(btn);
			$(form).append(detail);

			$('.ec_detail').append(form);
			$(detail).show();

			tinymce.init({
				// General options
				language :                          "<?php echo Config::get('lang') ?>",
				entity_encoding :                   "raw",
				mode :                              "textareas",
				theme :                             "advanced",
				editor_selector :                   "wysiwyg",
				editor_deselector :                 "textarea",
				selector :                			"textarea",
				plugins :                           "safari,pagebreak,style,layer,table,save,advhr,advimage,advlink,emotions,iespell,inlinepopups,insertdatetime,preview,media,searchreplace,print,contextmenu,paste,directionality,fullscreen,noneditable,visualchars,nonbreaking,xhtmlxtras,template",
				elements :                          "registration_license",
				theme_advanced_toolbar_location :   "top",
				theme_advanced_buttons1 :           "preview,newdocument,|,bold,italic,underline,strikethrough,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect,fontselect,fontsizeselect",
				theme_advanced_buttons2 :           "pastetext,pasteword,|,search,replace,|,bullist,numlist,|,outdent,indent,blockquote,|,undo,redo,|,link,unlink,anchor,image,cleanup,help,code,|,insertdate,inserttime,|,forecolor,backcolor",
				theme_advanced_buttons3 :           "tablecontrols,|,hr,removeformat,visualaid,|,sub,sup,|,charmap,emotions,iespell,media,advhr,|,print,|,ltr,rtl,|,fullscreen",
				theme_advanced_buttons4 :           "insertlayer,moveforward,movebackward,absolute,|,styleprops,|,cite,abbr,acronym,del,ins,attribs,|,visualchars,nonbreaking,template,pagebreak",
				theme_advanced_toolbar_align :      "left",
				theme_advanced_statusbar_location : "bottom",
				theme_advanced_resizing :           false,
				height :                            "480px",
				width :                             "680px",
				extended_valid_elements :			"iframe[src|width|height|name|align]",
				convert_urls :						0,
				remove_script_host :				0
			});
		});
	})


</script>
