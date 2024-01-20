<?php

/**
 * Editing of member
 * 
 * @author Michal Kliment, Jakub Juračka
 */

// IDE complementation
if (FALSE) : ?><script type="text/javascript">
<?php endif

?>

var preapproved_id = '<?= $preapproved_id ?>';
var current_id = $('#sequence_id').val();
var current_num = $('#order_number').val();

if($('#type').val() == preapproved_id)
{
	$("#sequence_id").live('change', function() {
		if($(this).val() == current_id)
		{
			$("#order_number").val(current_num);
			return;
		}

		$.getJSON("<?php echo url_lang::base() ?>json/get_sequence_number/", {
			sequence_id: $(this).val()
		}, function(data) {
			$("#order_number").val(data);
		});
	});
}