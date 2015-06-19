<?php
/**
 * Members fees add javascript view.
 * Sets up times.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#fee_type").live('change', function (){
		
		var type = $(this).val();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_type/", {'type': type}, function (data){
			
			var first_option = $("#fee_id option:first").clone();
			$("#fee_id").html(first_option);
			
			$.each(data, function (index, fee){
				$("#fee_id").append('<option value="' + fee.id + '">' + fee.name + '</option>');
			});
		});		
	});
	
	/*$("#fee_id").live('change', function (){
		var fee_id = $(this).val();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_member_fee_dates_by_fee_id/", {'fee_id': fee_id, 'activation_date': $("#activation_date").val()}, function (data){
			
			$("#activation_date").val(data.activation_date);
			$("#deactivation_date").val(data.deactivation_date);
			
		});
	});*/
	
	$("#invoicing").live('change', function (){
		var invoicing = $(this).is(':checked');
		
		$("#invoicing_auto, #invoicing_period, #invoicing_type, #account_assignment_id, #order_id").parent().parent().toggle(invoicing);
	});
	
	$("#invoicing").trigger('change');