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
	var fee_empty = $("#fee_id").val() == "";
	// time-limited discount has been prefilled from default discount of fee
	var discount_from_fee = false;
	var amount_editable = $("#amount").val() == "";

	$("#amount").live('change', function (){
		amount_editable = $(this).val() == "";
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
		$("#invoicing_period").trigger('change');
		
		$("#invoicing_type").toggleClass("required", isInvoicingOn);
		$("th.invoicing_type").toggleClass("label_required", isInvoicingOn);
		$("#invoicing_type").parent().parent().toggle(isInvoicingOn);
		$("#invoicing_type").trigger('change');
		
		$("#due_days").toggleClass("required", isInvoicingOn);
		$("th.due_days").toggleClass("label_required", isInvoicingOn);
		$("#due_days").parent().parent().toggle(isInvoicingOn);
	});
	
	$("#type_id, #speed_class_id, #cto_connection_type_id").live('change', function (){
		var type_id = $("#type_id").val();
		var speed_class_id = $("#speed_class_id").val();
		var cto_connection_type_id = $("#cto_connection_type_id").val();
		
		var isInternet = (['<?php echo implode("','", explode(';', Settings::get('fee_types_internet'))) ?>'].includes(type_id));
		
		var hasPhoneGroup = (
				type_id == '<?php echo (int) Settings::get('fee_type_vpn') ?>' ||
				type_id == '<?php echo (int) Settings::get('fee_type_voip') ?>'
		);
		
		var isInvoicingOn = $("#invoicing").is(":checked");
		
		$("#speed_class_id").toggleClass("required", isInternet);
		$("th.speed_class_id").toggleClass("label_required", isInternet);
		$("#speed_class_id").parent().parent().toggle(isInternet);

		$("#cto_connection_type_id").toggleClass("required", isInternet);
		$("th.cto_connection_type_id").toggleClass("label_required", isInternet);
		$("#cto_connection_type_id").parent().parent().toggle(isInternet);
		
		$("#phone_group_id").toggleClass("required", hasPhoneGroup);
		$("th.phone_group_id").toggleClass("label_required", hasPhoneGroup);
		$("#phone_group_id").parent().parent().toggle(hasPhoneGroup);
		$("#phone_group_id").trigger('change');
		
		$('#invoicing_with_number').parent().parent().parent().toggle(isInvoicingOn && hasPhoneGroup);

		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_type/", {
			'type_id': type_id,
			'speed_class_id': speed_class_id,
			'cto_connection_type_id': cto_connection_type_id
		}, function(data) {
			
			var $first_option = $("#fee_id").find("option[value='']").clone();
			
			var fee_id = parseInt($("#fee_id").val());
			
			$("#fee_id").html("");
			$first_option.appendTo($("#fee_id"));
			
			var found = false;
			
			for (id in data)
			{
				$("<option>")
					.attr('value', data[id].id)
					.text(data[id].name)
					.appendTo($("#fee_id"));
				
					if (data[id].id == fee_id)
						found = true;
			}
			
			if (found)
				$("#fee_id").val(fee_id);
			else
				$("#fee_id").trigger("change");
		});
	});
	
	$("#cto_connection_type_id").live('change', function (){
		
		var cto_connection_type_id = $(this).val();
		var speed_class_id = $("#speed_class_id").val();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_speed_classes_by_cto_connection_type/", {
			'cto_connection_type_id': cto_connection_type_id
		}, function(data) {

			var $first_option = $("#speed_class_id").find("option[value='']").clone();

			$("#speed_class_id").html("");
			$first_option.appendTo($("#speed_class_id"));

			for (id in data)
			{
				$("<option>")
					.attr('value', data[id].id)
					.text(data[id].name)
					.appendTo($("#speed_class_id"));
			}
			
			$("#speed_class_id").val(speed_class_id);
		});
	});

	$("#fee_id").live('change', function (){
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fee_by_id/", {'id': $(this).val()}, function(data) {

			if (amount_editable && data.default_amount)
				$("#amount").val(data.default_amount);
			
			if (data.speed_class_id && !$("#speed_class_id").val())
			{
				$("#speed_class_id").val(data.speed_class_id);
				$("#speed_class_id").trigger('change');
			}
			
			if (data.cto_connection_type_id && !$("#cto_connection_type_id").val())
			{
				$("#cto_connection_type_id").val(data.cto_connection_type_id);
				$("#cto_connection_type_id").trigger('change');
			}
			
			if (fee_empty && data.default_invoicing)
			{
				$("#invoicing").prop('checked', true);
				$("#invoicing").trigger('change');
				
				$("#invoicing_auto").prop('checked', data.default_invoicing_auto);
				
				if (!$("#invoicing_period").val() && data.default_invoicing_period)
				{
					$("#invoicing_period").val(data.default_invoicing_period);
					$("#invoicing_period").trigger('change');
				}
				
				if (!$("#invoicing_type").val() && data.default_invoicing_type)
				{
					$("#invoicing_type").val(data.default_invoicing_type);
					$("#invoicing_type").trigger('change');
				}
				
				if (!$("#account_assignment_id").val() && data.default_account_assignment_id)
				{
					$("#account_assignment_id").val(data.default_account_assignment_id);
					$("#account_assignment_id").trigger('change');
				}
				
				if (!$("order_id").val() && data.default_order_id)
				{
					$("order_id").val(data.default_order_id);
					$("order_id").trigger('change');
				}
				
				if (!$("#invoicing_grouped").val() && data.default_invoicing_grouped_type)
				{
					$("#invoicing_grouped").val(data.default_invoicing_grouped_type);
					$("#invoicing_grouped").trigger('change');
				}
				
				$("#invoicing_with_date").prop('checked', data.default_invoicing_with_date);
			}
			
			// default time-limited discount of fee
			if (fee_empty && data.id)
			{
				var has_default_discount = (
					data.default_discount_amount !== null &&
					data.default_discount_amount !== "" &&
					(data.default_discount_end_date || data.default_discount_months)
				);
				
				if (has_default_discount)
				{
					$("#discount").prop('checked', true);
					$("#discount_amount").val(data.default_discount_amount);
					
					if (data.default_discount_months)
					{
						$("#discount_end_type").val(<?php echo Members_fees_Controller::DISCOUNT_END_MONTHS ?>);
						$("#discount_months").val(data.default_discount_months);
						$("#discount_end_date").val("");
					}
					else
					{
						$("#discount_end_type").val(<?php echo Members_fees_Controller::DISCOUNT_END_DATE ?>);
						$("#discount_end_date").val(data.default_discount_end_date);
						$("#discount_months").val("");
					}
					
					discount_from_fee = true;
					$("#discount").trigger('change');
				}
				// discount of previously selected fee is removed
				else if (discount_from_fee)
				{
					$("#discount").prop('checked', false);
					$("#discount_amount, #discount_months, #discount_end_date").val("");
					
					discount_from_fee = false;
					$("#discount").trigger('change');
				}
			}
		});
		
	});

	$("#member_id").live('change', function (){
		$.getJSON("<?php echo url_lang::base() ?>json/get_contracts_by_member/", {'member_id': $(this).val()}, function(data) {

			var $first_option = $("#contract_id").find("option[value='']").clone();
			
			$("#contract_id").html("");
			$first_option.appendTo($("#contract_id"));
			
			for (id in data)
			{
				$("<option>")
					.attr('value', id)
					.text(data[id])
					.appendTo($("#contract_id"));
			}

			$("#contract_id").trigger('change');

		});

		$.getJSON("<?php echo url_lang::base() ?>json/get_phone_groups_by_member_id/", {'member_id': $(this).val()}, function(data) {

			var $first_option = $("#phone_group_id").find("option[value='']").clone();
			
			$("#phone_group_id").html("");
			$first_option.appendTo($("#phone_group_id"));
			
			for (id in data)
			{
				$("<option>")
					.attr('value', id)
					.text(data[id])
					.appendTo($("#phone_group_id"));
			}

			$("#phone_group_id").trigger('change');

		});
	});
	
	// time-limited discount
	$("#discount, #discount_end_type").live("change", function (){
		var isDiscountOn = $("#discount").is(":checked");
		var isEndByMonths = ($("#discount_end_type").val() == <?php echo Members_fees_Controller::DISCOUNT_END_MONTHS ?>);
		
		$("#discount_amount").toggleClass("required", isDiscountOn);
		$("th.discount_amount").toggleClass("label_required", isDiscountOn);
		$("#discount_amount").parent().parent().toggle(isDiscountOn);
		
		$("#discount_end_type").parent().parent().toggle(isDiscountOn);
		
		$("#discount_end_date").toggleClass("required", isDiscountOn && !isEndByMonths);
		$("th.discount_end_date").toggleClass("label_required", isDiscountOn && !isEndByMonths);
		$("#discount_end_date").parent().parent().toggle(isDiscountOn && !isEndByMonths);
		
		$("#discount_months").toggleClass("required", isDiscountOn && isEndByMonths);
		$("th.discount_months").toggleClass("label_required", isDiscountOn && isEndByMonths);
		$("#discount_months").parent().parent().toggle(isDiscountOn && isEndByMonths);
	});
	
	$("#type_id, #cto_connection_type_id, #fee_id, #invoicing, #discount").trigger("change");
