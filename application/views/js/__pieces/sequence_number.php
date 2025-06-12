<?php
/**
 * Sequence number of members
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var original_sequence_number = $("#sequence_number").val();

	function update_required(changed)
	{
		$("#sequence_number").toggleClass('required', changed);
		$("#sequence_number").parent().parent().find('th').toggleClass('label_required', changed);

		$("#sequence_id").toggleClass('required', changed);
		$("#sequence_id").parent().parent().find('th').toggleClass('label_required', changed);
	}
	
	$("#sequence_id, #sequence_number").live('change', function (){

		var sequence_id = $("#sequence_id").val();
		var sequence_number = $("#sequence_number").val();
		
<?php if ($update_required): ?>
		update_required(sequence_id != "");
<?php endif; ?>

		if ($(this).attr('id') == 'sequence_id' || sequence_number == "")
		{
			$.getJSON('<?php echo url_lang::base() ?>/json/get_sequence_number/', { sequence_id: sequence_id, sequence_number: original_sequence_number }, function (data)
			{	
				$("#sequence_number").val(data);
			});
		}
	});

<?php if ($update_required): ?>
	update_required($("#sequence_id").val() != "");
<?php endif; ?>