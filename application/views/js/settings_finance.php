<?php
/**
 * Settings finance javascript view.
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	$('#invoicing_fees_automatically_enabled').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.automatic_invoicing_sequence').parent().show();
		} else {
			$('th.automatic_invoicing_sequence').parent().hide();
		}
	}).change();
	
	$('#invoicing_voip_automatically_enabled').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.bookkeeping_account_voip').parent().show();
		} else {
			$('th.bookkeeping_account_voip').parent().hide();
		}
	}).change();
	
	$('#vpn_invoicing_enabled').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.bookkeeping_account_vpn').parent().show();
		} else {
			$('th.bookkeeping_account_vpn').parent().hide();
		}
	}).change();
	
	$('#create_voucher_for_member_fee_payment').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.member_fee_voucher_sequence').parent().show();
		} else {
			$('th.member_fee_voucher_sequence').parent().hide();
		}
	}).change();
	
	$('#notification_invoicing').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.notification_invoicing_group').parent().show();
		} else {
			$('th.notification_invoicing_group').parent().hide();
		}
	}).change();
	
	$('#notification_fee_expiration').change(function (){
	
		if ($(this).is(":checked")) {
			$('th.notification_fee_expiration_group').parent().show();
		} else {
			$('th.notification_fee_expiration_group').parent().hide();
		}
	}).change();
	
	var settingsFinanceFeesCount = 2;
	var settingsFinanceFeesOptions = [];
	
	$('.fee_types').live('change', function() {
		var selectedValue = $(this).val();

		if (selectedValue != 0 && $(this).attr('id') == $('.fee_types').last().attr('id'))
		{
			var newDropdownFee = $(this).clone();
			newDropdownFee.removeAttr('selected');
			newDropdownFee.attr('id', 'invoicing_fee_type' + settingsFinanceFeesCount);
			newDropdownFee.attr('name', 'invoicing_fee_type' + settingsFinanceFeesCount);
			newDropdownFee.attr('data-index', settingsFinanceFeesCount);
			
			var thisDropdownIndex = parseInt($(this).attr('data-index'), 10);
			
			var newDropdownAccount = $('#invoicing_fee_account' + thisDropdownIndex).clone();
			newDropdownAccount.removeAttr('selected');
			newDropdownAccount.attr('id', 'invoicing_fee_account' + settingsFinanceFeesCount);
			newDropdownAccount.attr('name', 'invoicing_fee_account' + settingsFinanceFeesCount);
			newDropdownAccount.attr('data-index', settingsFinanceFeesCount);
			
			settingsFinanceFeesCount++;
			
			var table = $(this).parent().parent();
			var row = $('<tr></tr>').append($('<td></td>').append(newDropdownFee.after(newDropdownAccount)));
			
			table.after(row);
		}
		else if (selectedValue == 0 && $(this).attr('id') != $('.fee_types').last().attr('id'))
		{
			$(this).parent().remove();
		}
		
		$('th.invoicing_fee_type1').attr('rowspan', settingsFinanceFeesCount - 1);
		
		checkFinanceFeesOptions();
	});
	
	$(document).ready(function(){
		$('#invoicing_fee_type1').attr('data-index', 1);
		$('#invoicing_fee_account1').attr('data-index', 1);
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fee_types_wo_voip", function( data ) {
			var options = [];
			
			options.push('<option value="0"><?php echo '--- ' . __('Choose') . ' ---' ?></option>');
			
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(key);
				options.push('">');
				options.push(val);
				options.push('</option>');
			});
			
			settingsFinanceFeesOptions = options.join('');
			
			$('#invoicing_fee_type1').html(settingsFinanceFeesOptions);
			
			var currentSettings = $.parseJSON('<?php echo Settings::get('invoicing_fees') ?>');

			$.each(currentSettings, function(fee, account){
				var newDropdownFee = $('#invoicing_fee_type' + (settingsFinanceFeesCount - 1)).clone();
				newDropdownFee.attr('id', 'invoicing_fee_type' + settingsFinanceFeesCount);
				newDropdownFee.attr('name', 'invoicing_fee_type' + settingsFinanceFeesCount);
				newDropdownFee.attr('data-index', settingsFinanceFeesCount);

				var newDropdownAccount = $('#invoicing_fee_account' + (settingsFinanceFeesCount - 1)).clone();
				newDropdownAccount.attr('id', 'invoicing_fee_account' + settingsFinanceFeesCount);
				newDropdownAccount.attr('name', 'invoicing_fee_account' + settingsFinanceFeesCount);
				newDropdownAccount.attr('data-index', settingsFinanceFeesCount);

				var table = $('#invoicing_fee_type' + (settingsFinanceFeesCount - 1)).parent().parent();
				table.after($('<tr></tr>').append($('<td></td>').append(newDropdownFee.after(newDropdownAccount))));

				$('#invoicing_fee_type' + (settingsFinanceFeesCount - 1)).val(fee);
				$('#invoicing_fee_account' + (settingsFinanceFeesCount - 1)).val(account);
				
				settingsFinanceFeesCount++;
			});

			$('th.invoicing_fee_type1').attr('rowspan', settingsFinanceFeesCount - 1);

			checkFinanceFeesOptions();
		});
	});
	
	function checkFinanceFeesOptions()
	{
		var selectedArr = [];
		
		$('.fee_types').each(function(){
			selectedArr.push($(this).val());
		});
		
		$('.fee_types').each(function(){
			var currentDD = $(this);
			var selected = currentDD.val();
			currentDD.html(settingsFinanceFeesOptions);
			
			$.each(selectedArr, function(key, id){
				if (id != 0 && id != selected)
					currentDD.find('option[value="' + id + '"]').remove();
			});
			
			currentDD.val(selected);
		});
	}
	
	$('#variable_symbols_enabled, #specific_symbols_enabled').live('change', function (){
		var enabled = $(this).is(':checked');
		
		if ($(this).attr('id') == 'variable_symbols_enabled')
			var element = $('#variable_symbols_generator_id');
		else
			var element = $('#specific_symbols_generator_id');
		
		element.parent().parent().toggle(enabled);
	});

	$('#variable_symbols_enabled, #specific_symbols_enabled').trigger('change');