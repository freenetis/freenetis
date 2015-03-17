<?php
/**
 * Accounts add JS view.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#account_attribute_id").autocomplete({
		source: "<?php echo url_lang::base() ?>json/account_attribute_id",
		close: function (event, ui) {
			$("#account_attribute_id").trigger('change');
		}
	});
	
	$("#account_attribute_id").live('change', function (){
		if ($("#name").val() == "")
		{
			$.getJSON("<?php echo url_lang::base() ?>json/get_account_attribute_by_id/", {id: $(this).val()}, function (data){
				$("#name").val(data.name);
			});
		}
	});
	
	