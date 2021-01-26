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
	
	$("#customer_service_id").live('change', function (){
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_customer_service_by_id/", {'id': $(this).val()}, function(data) {
			console.log(data);
			var date = new Date($("#activation_date").val());

			if (data.amount)
				$("#amount").val(data.amount);
			
			if (data.benefit_amount && data.benefit_duration)
			{
				$("#benefit_amount").val(data.benefit_amount);

				date.setMonth(date.getMonth() + data.benefit_duration);
				date.setDate(date.getDate() - 1);

				$("#benefit_end_date").val(date.toISOString().substr(0, 10));
			}
			
			if (data.minimum_duration)
			{
				date.setMonth(date.getMonth() + data.minimum_duration);
				date.setDate(date.getDate() - 1);

				$("#deactivation_date").val(date.toISOString().substr(0, 10));
			}
			if(data.maximum_duration)
			{
				date.setMonth(date.getMonth() + data.maximum_duration);
				date.setDate(date.getDate() - 1);

				$("#deactivation_date").val(date.toISOString().substr(0, 10));
			}
			else
			{
				$("#deactivation_date").val("<?php echo Settings::get('fee_default_date_to') ?>");
			}

			$("#invoicing").prop('checked', true);
			$("#invoicing").trigger('change');
			$("#invoicing_auto").prop('checked', true);
			
			if (data.default_invoicing_type)
				$("#invoicing_type").val(data.default_invoicing_type);
			
			if (data.default_invoicing_period)
				$("#invoicing_period").val(data.default_invoicing_period);
			
			if (data.default_due_days)
				$("#due_days").val(data.default_due_days);
			
			if (data.default_account_assignment_id)
				$("#account_assignment_id").val(data.default_account_assignment_id);
			
			if (data.default_order_id)
				$("order_id").val(data.default_order_id);
			
			if (data.default_invoicing_grouped_type)
				$("#invoicing_grouped").val(data.default_invoicing_grouped_type);
			
			$("#invoicing_with_date").prop('checked', true);
		});
		
	});