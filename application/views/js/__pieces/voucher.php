<?php
/**
 * Voucher contact information javascript view.
 * Sets partner information fields when member is selected. 
 * Sets account assignment dropdown according to selected voucher type.
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$('#member_id').change(function (){
		var memberid = $(this).val();
		
		if (memberid != 0) {
			$.getJSON("<?php echo url_lang::base() ?>json/get_member/" + memberid, function(member)
			{
				$('#partner_name').val(member['name']);
				$('#partner_street').val(member['partner_street']);
				$('#partner_street_number').val(member['partner_street_number']);
				$('#partner_town').val(member['partner_town']);
				$('#partner_zip_code').val(member['partner_zip_code']);
				$('#partner_country').val(member['partner_country_id']);
				$('#organization_identifier').val(member['organization_identifier']);
				$('#vat_organization_identifier').val(member['vat_organization_identifier']);
			});
		} else {
			$('#partner_name').val('');
			$('#partner_street').val('');
			$('#partner_street_number').val('');
			$('#partner_town').val('');
			$('#partner_zip_code').val('');
			$('#partner_country').val('');
			$('#organization_identifier').val('');
			$('#vat_organization_identifier').val('');
		}
	});	
	
	$("#voucher_type").change(function()
	{
		var type = $(this).val();
		$("#account_assignment").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$.getJSON("<?php echo url_lang::base() ?>json/get_accounts_by_voucher_type/" + type, function(data)
		{
			var options = [];
			options.push('<option value="');
			options.push(0);
			options.push('">');
			options.push('<?php echo __('No assignment') ?>');
			options.push('</option>');
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(val['id']);
				options.push('">');
				options.push(val['name']);
				options.push('</option>');
			});
			$("#account_assignment").html(options.join(''));
		});
	});