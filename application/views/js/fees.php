<?php
/**
 * Fees javascript view.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	// default time-limited discount
	$("#default_discount, #default_discount_end_type").live("change", function (){
		var isDiscountOn = $("#default_discount").is(":checked");
		var isEndByMonths = ($("#default_discount_end_type").val() == <?php echo Members_fees_Controller::DISCOUNT_END_MONTHS ?>);
		
		$("#default_discount_amount").toggleClass("required", isDiscountOn);
		$("th.default_discount_amount").toggleClass("label_required", isDiscountOn);
		$("#default_discount_amount").parent().parent().toggle(isDiscountOn);
		
		$("#default_discount_end_type").parent().parent().toggle(isDiscountOn);
		
		$("#default_discount_end_date").toggleClass("required", isDiscountOn && !isEndByMonths);
		$("th.default_discount_end_date").toggleClass("label_required", isDiscountOn && !isEndByMonths);
		$("#default_discount_end_date").parent().parent().toggle(isDiscountOn && !isEndByMonths);
		
		$("#default_discount_months").toggleClass("required", isDiscountOn && isEndByMonths);
		$("th.default_discount_months").toggleClass("label_required", isDiscountOn && isEndByMonths);
		$("#default_discount_months").parent().parent().toggle(isDiscountOn && isEndByMonths);
	});
	
	$("#default_discount").trigger("change");
