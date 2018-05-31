<?php
/**
 * Phone invoices import javascript view.
 * 
 * @author David Raška
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$('#driver').change(function ()
	{		
		switch ($(this).val())
		{
<?php foreach ($types as $driver => $type): ?>
			case '<?php echo $driver ?>':
<?php if ($type == Parser_Phone_Invoice::TYPE_TEXTAREA): ?>
		
				$('input[id^=file_]').removeClass('required');
				$("input[id^=file_]").parent().parent().find("label").removeClass('label_required');
				$('input[id^=file_]').parent().parent().hide();
		
				$('#text').addClass('required');
				$("#text").parent().parent().find("label").addClass('label_required');
				$('#text').parent().parent().show();
				
<?php elseif ($type == Parser_Phone_Invoice::TYPE_UPLOAD): ?>
	
				$('#text').removeClass('required');
				$("#text").parent().parent().find("label").removeClass('label_required');
				$('#text').parent().parent().hide();
				
<?php for ($i = 1; $i <= $files[$driver]; $i++): ?>
				$('#file_<?php echo $i ?>').addClass('required');
				$("#file_<?php echo $i ?>").parent().parent().find("label").addClass('label_required');
				$('#file_<?php echo $i ?>').parent().parent().show();
<?php endfor ?>
				
<?php endif ?>
				break;
		
<?php endforeach ?>
			default:
				$('#text, input[id^=file_]').parent().parent().hide();
				break;
		}
		
		var files_input = $('input[id^=file_]');
		//var files_input_row = file.parent().parent();
		
		//files_input.toggleClass('required', type == <?php echo	Parser_Phone_Invoice::TYPE_UPLOAD ?>);
		
	}).trigger('change');
	