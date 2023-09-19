<?php
/**
 * Fees add/edit javascript view.
 * Toggles visibility of inputs for internet type
 * 
 * @author David Raska
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#type_id").live('change', function (){
		var type_id = $(this).val();
		
		var isInternet = (['<?php echo implode("','", explode(';', Settings::get('fee_types_internet'))) ?>'].includes(type_id));
		var isVPN = (type_id == <?php echo Settings::get('fee_type_vpn')?>);
		
		$("#default_speed_class_id").parent().parent().toggle(isInternet);
		$("#default_cto_connection_type").parent().parent().toggle(isInternet);
		$("#default_cto_connection_type").toggleClass("required", isInternet);
		$("th.default_cto_connection_type").toggleClass("label_required", isInternet);
	});
	
	$("#default_invoicing").live('change', function (){
		var isInvoicing = $(this).is(":checked");
		
		$('#default_invoicing_auto').parent().parent().parent().toggle(isInvoicing);
		$('#default_invoicing_period').parent().parent().toggle(isInvoicing);
		$('#default_invoicing_type').parent().parent().toggle(isInvoicing);
		$('#default_invoicing_grouped_type').parent().parent().toggle(isInvoicing);
		$('#default_invoicing_with_date').parent().parent().parent().toggle(isInvoicing);
		$('#default_account_assignment_id').parent().parent().toggle(isInvoicing);
		$('#default_order_id').parent().parent().toggle(isInvoicing);
	});
	
	$("#type_id, #default_invoicing").trigger('change');