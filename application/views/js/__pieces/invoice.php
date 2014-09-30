<?php
/**
 * Invoice contact information javascript view.
 * Hides/Shows contact and payment information in invoice form.
 * Changes options in account assignment dropdown in invoice form.
 * Changes options in rounding type dropdown in invoice form.
 * Sets partner information fields when member is selected. 
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$('#payment_method').change(function (){
		var pm = $(this).val();

		if ((pm != <?php echo Invoice_Model::PM_TRANSFER ?>) && (pm != <?php echo Invoice_Model::PM_POSTAL_ORDER ?>)) {
			$('th.account_nr').parent().hide();
			$('th.var_sym_auto').parent().hide();
			$('th.var_sym').parent().hide();
			$('th.spec_sym').parent().hide();
			$('th.con_sym').parent().hide();
		} else {
			$('th.account_nr').parent().show();
			$('th.var_sym_auto').parent().show();      
			$('th.spec_sym').parent().show();
			$('th.con_sym').parent().show();
			
			if ($('#var_sym_auto').is(':checked')) {
				$('th.var_sym').parent().hide();
			} else {
				$('th.var_sym').parent().show();
			}
		}
	}).change();

	$('#var_sym_auto').change(function (){

		if ($('#var_sym_auto').is(':checked')) {
			$('th.var_sym').parent().hide();
		} else {
			$('th.var_sym').parent().show();
		}
	}).change();

	$('#payment_method').change(function (){
		var pm = $(this).val();
		
		$("#rounding_type").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$.getJSON("<?php echo url_lang::base() ?>json/get_rounding_types/" + pm, function(data)
		{
			var options = [];
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(key);
				options.push('"');
				
				
				if ((pm == <?php echo Invoice_Model::PM_NOT_SPECIFIED ?>) ||
					(pm == <?php echo Invoice_Model::PM_CARD?>) ||
					(pm == <?php echo Invoice_Model::PM_TRANSFER ?>))
				{
					if (key == <?php echo Settings::get('default_rounding') ?>)
					{
						options.push(' selected');
					}
				}
				else
				{
					if (key == <?php echo Settings::get('default_rounding_cash') ?>)
					{
						options.push(' selected');
					}
				}
				
				options.push('>');
				options.push(val);
				options.push('</option>');
			});
			$("#rounding_type").html(options.join(''));
		});
	});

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
				$('#phone_number').val(member['phone_number']);
				$('#email').val(member['email']);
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
			$('#phone_number').val('');
			$('#email').val('');
		}
	});
	
	$("#invoice_type").change(function()
	{
		var type = $(this).val();
		$("#account_assignment").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$.getJSON("<?php echo url_lang::base() ?>json/get_accounts_by_invoice_type/" + type, function(data)
		{
			var options = [];
			options.push('<option value="');
			options.push(0);
			options.push('">');
			options.push('<?php echo __('No accounting') ?>');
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
	
	$("#payment_method, #member_id, #invoice_type").change(function()
	{
		var pm = $('#payment_method').val();
		var memberid = $('#member_id').val();
		var type;

		if ($('#invoice_type').length)
			type = $('#invoice_type').val();
		else
			type = "<?php if (isset($invoice_type)) echo $invoice_type; ?>";

		
		if ((pm == <?php echo Invoice_Model::PM_TRANSFER ?>) || 
			(pm == <?php echo Invoice_Model::PM_POSTAL_ORDER ?>))
		{
			$('#account_nr').val('');
			$('#spec_sym').val('');
			
			if (type == <?php echo Invoice_Model::TYPE_ISSUED ?>)
				$('#account_nr').val('<?php $bank_acc = new Bank_account_Model(Settings::get('default_bank_account'));
										echo $bank_acc->account_nr . '/' . $bank_acc->bank_nr; ?>');
			
			$.getJSON("<?php echo url_lang::base() ?>json/get_members_banking_info/" + memberid, function(data)
			{
				if (type == <?php echo Invoice_Model::TYPE_ISSUED ?>)
					$('#spec_sym').val(data['var_sym']);
				else
					$('#account_nr').val(data['account_nr']);
			});
		}
		else
		{
			$('#account_nr').val('');
			$('#spec_sym').val('');
		}
	});