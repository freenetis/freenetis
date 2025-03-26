<?php
/**
 * Requests add/edit javascript view.
 * Hides or shows suggest amount according to the current type in form.
 * 
 * @author Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var sequence_label = $("#sequence_id").parent().parent().find("label").text();

	var another_sequences = {
<?php foreach (Sequence_Model::get_types() as $type => $name): ?>
		<?php echo $type ?>: "<?php echo Sequence_Model::get_type(Sequence_Model::has_another_sequence($type)) ?>",
<?php endforeach ?>
	}
	
	var bank_accounts = {
<?php foreach (Sequence_Model::get_types() as $type => $name): ?>
		<?php echo $type ?>: <?php echo Sequence_Model::has_bank_account($type) ? 'true' : 'false' ?>,
<?php endforeach ?>
	}
	
	$('#type').live('change', function (){
		var type = $(this).val();
		
		var has_another_sequence = another_sequences[type] != "";
		var has_bank_account = bank_accounts[type];
		
		$("#sequence_id").parent().parent().toggle(has_another_sequence);
		$("#bank_account_id").parent().parent().toggle(has_bank_account);
		
		if (has_another_sequence)
			$("#sequence_id").parent().parent().find("label").text(another_sequences[type] + ' - ' + sequence_label);
	});

	$('#type').trigger('change');
