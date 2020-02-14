<?php
/**
 * Members fees javascript view.
 * Sets up datepickers.
 * 
 * @author Michal Kliment, Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#fee_type_id").live("change", function (){
		var type = $(this).val();
		var fee_id = $("#fee_id").val();
		var first_option = $("#fee_id option:first").clone();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_type/", {'type': type}, function(data) {
			$("#fee_id").html("");
			$("#fee_id").append(first_option);
			
			for (i in data)
			{
				$("#fee_id").append("<option value="+data[i].id+">"+data[i].name+"</option>")
			}
			
			$("#fee_id").val(fee_id);
		});
		
		var isInternet = (type == <?php echo (int) Settings::get('fee_type_internet') ?>);
		var hasPhoneGroup = (
				type == <?php echo (int) Settings::get('fee_type_vpn') ?> ||
				type == <?php echo (int) Settings::get('fee_type_voip') ?>
		);
		
		var isInvoicingOn = $("#invoicing").is(":checked");
		
		$("#speed_class_id").toggleClass("required", isInternet);
		$("th.speed_class_id").toggleClass("label_required", isInternet);
		$("#speed_class_id").parent().parent().toggle(isInternet);
		
		$("#phone_group_id").toggleClass("required", hasPhoneGroup);
		$("th.phone_group_id").toggleClass("label_required", hasPhoneGroup);
		$("#phone_group_id").parent().parent().toggle(hasPhoneGroup);
		
		$('#invoicing_with_number').parent().parent().parent().toggle(isInvoicingOn && hasPhoneGroup);
		
		var fee_add_popup_link = $("#fee_id").next();
		
		fee_add_popup_link.attr('id', 'popup-link-' + parseInt(str_replace('popup-link-', '', fee_add_popup_link.attr('id'))) + 1);
		fee_add_popup_link.attr('href', '<?php echo url_lang::base () ?>fees/add/' + type);
	});
	
	$("#invoicing").live("change", function (){
		var isInvoicingOn = $(this).is(":checked");
		
		var hasPhoneGroup = (
			$("#fee_type_id").val() == <?php echo (int) Settings::get('fee_type_vpn') ?> ||
			$("#fee_type_id").val() == <?php echo (int) Settings::get('fee_type_voip') ?>
		);
		
		$("#invoicing_auto").parent().parent().parent().toggle(isInvoicingOn);
		$("#invoicing_period").parent().parent().toggle(isInvoicingOn);
		$("#due_days").parent().parent().toggle(isInvoicingOn);
		$("#invoicing_type").parent().parent().toggle(isInvoicingOn);
		$('#account_assignment_id').parent().parent().toggle(isInvoicingOn);
		$('#order_id').parent().parent().toggle(isInvoicingOn);
		$('#invoicing_grouped').parent().parent().parent().toggle(isInvoicingOn);
		$('#invoicing_with_date').parent().parent().parent().toggle(isInvoicingOn);
		$('#invoicing_with_number').parent().parent().parent().toggle(isInvoicingOn && hasPhoneGroup);
		
		$("#invoicing_period").toggleClass("required", isInvoicingOn);
		$("th.invoicing_period").toggleClass("label_required", isInvoicingOn);
		$("#invoicing_period").parent().parent().toggle(isInvoicingOn);
		
		$("#invoicing_type").toggleClass("required", isInvoicingOn);
		$("th.invoicing_type").toggleClass("label_required", isInvoicingOn);
		$("#invoicing_type").parent().parent().toggle(isInvoicingOn);
		
		$("#due_days").toggleClass("required", isInvoicingOn);
		$("th.due_days").toggleClass("label_required", isInvoicingOn);
		$("#due_days").parent().parent().toggle(isInvoicingOn);
	});
	
	$("#fee_type_id, #fee_id, #contract_id, #invoicing").trigger("change");
