<?php
/**
 * Members fees add javascript view.
 * Sets up datepickers.
 * 
 * @author Michal Kliment, Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#fee_id").live('change', function (){
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fee_by_id/", {'id': $(this).val()}, function(data) {
			if (data.default_amount)
				$("#amount").val(data.default_amount);
			
			if (data.default_speed_class_id)
				$("#speed_class_id").val(data.default_speed_class_id);
			
			if (data.default_duration)
			{
				var date = new Date($("#activation_date").val());
				
				date.setMonth(date.getMonth() + data.default_duration);
				date.setDate(date.getDate() - 1);

				$("#deactivation_date").val(date.toISOString().substr(0, 10));
			}
			else
			{
				$("#deactivation_date").val("<?php echo Settings::get('fee_default_date_to') ?>");
			}
			
			if (data.default_invoicing)
			{
				$("#invoicing").prop('checked', true);
				$("#invoicing").trigger('change');
				
				$("#invoicing_auto").prop('checked', data.default_invoicing_auto);
				
				if (data.default_invoicing_period)
					$("#invoicing_period").val(data.default_invoicing_period);
				
				if (data.default_invoicing_type)
					$("#invoicing_type").val(data.default_invoicing_type);
				
				if (data.default_account_assignment_id)
					$("#account_assignment_id").val(data.default_account_assignment_id);
				
				if (data.default_order_id)
					$("order_id").val(data.default_order_id);
				
				if (data.default_invoicing_grouped_type)
					$("#invoicing_grouped").val(data.default_invoicing_grouped_type);
				
				$("#invoicing_with_date").prop('checked', data.default_invoicing_with_date);
			}
		});
		
	});
	
	$("#fee_type_id").live("change", function (){
		var member_id = "<?php echo $member_id ?>";
		var fee_type_id = $(this).val();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_members_fee_activation_date_by_member_and_fee_type/", {'member_id': member_id, 'fee_type_id': fee_type_id}, function(activation_date) {
			$("#activation_date").val(activation_date);
		});
	});
	
	$("#fee_type_id").trigger("change");
	
	$("#contract_id").live("change", function (){
		$.getJSON("<?php echo url_lang::base() ?>json/get_contract_by_id/", {'id': $(this).val()}, function(contract) {
			if (contract.id)
			{
				var deactivation_date = "";
				
				if (!contract.auto_switch_to_indefinite)
				{
					deactivation_date = contract.end_date;
				}
				else
				{
					deactivation_date = "<?php echo Settings::get('fee_default_date_to') ?>";
				}
				
				$("#deactivation_date").val(deactivation_date);
			}
		});
	});