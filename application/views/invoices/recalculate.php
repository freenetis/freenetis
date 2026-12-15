<h2><?php echo $headline ?></h2>
<br />

<div id="recalculate_progress">
	<p id="recalculate_state"><?php echo __('Recalculating') ?>&hellip;</p>
	<div style="width: 500px; height: 20px; border: 1px solid #999; background: #fff; margin: 10px 0;">
		<div id="recalculate_bar" style="width: 0; height: 100%; background: #5b9bd5;"></div>
	</div>
	<p id="recalculate_count"></p>
</div>

<div id="recalculate_result" style="display: none;"></div>

<p>
	<?php echo html::anchor('invoices/show_all', __('Back to the list of invoices')) ?>
</p>

<script type="text/javascript"><!--
$(document).ready(function ()
{
	var started = <?php echo (int) $started ?>;
	var finished = false;
	var processedText = '<?php echo addslashes(__('Processed members')) ?>';

	function showResult(state, messages)
	{
		finished = true;

		var cls = (state == 'done') ? 'status_message_success' :
				((state == 'error') ? 'status_message_error' : 'status_message_warning');

		var html = '';

		$.each(messages || [], function (i, message)
		{
			html += '<p>' + $('<div/>').text(message).html() + '</p>';
		});

		$('#recalculate_progress').hide();
		$('#recalculate_result').html(
			'<div class="' + cls + '">' + html + '</div>'
		).show();
	}

	function poll()
	{
		if (finished)
		{
			return;
		}

		$.getJSON('<?php echo url_lang::base() ?>invoices/recalculate_progress', {'t': new Date().getTime()}, function (data)
		{
			if (finished)
			{
				return;
			}

			// progress of previous recalculation
			if (!data || data.state == 'none' || data.time < started)
			{
				setTimeout(poll, 2000);
				return;
			}

			if (data.state == 'running')
			{
				var percent = data.total ? Math.floor(100 * data.processed / data.total) : 0;

				$('#recalculate_bar').css('width', percent + '%');
				$('#recalculate_count').text(
					processedText + ': ' + data.processed + ' / ' + data.total + ' (' + percent + ' %)'
				);

				setTimeout(poll, 2000);
			}
			else
			{
				showResult(data.state, data.messages);
			}
		}).fail(function ()
		{
			setTimeout(poll, 5000);
		});
	}

<?php if ($from_year): ?>
	$.ajax({
		url: '<?php echo url_lang::base() ?>invoices/recalculate_run/<?php echo (int) $from_year ?>',
		type: 'POST',
		dataType: 'json',
		timeout: 0,
		success: function (data)
		{
			// the other recalculation is running (progress is not written)
			if (data && data.state == 'locked')
			{
				showResult('warning', data.messages);
			}
		}
		// errors are ignored (e.g. timeout of proxy), result is read from progress
	});
<?php endif ?>

	setTimeout(poll, 1000);
});
//--></script>
