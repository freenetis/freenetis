<?php
/**
 * Invoice item information javascript view.
 * Changes options in account assignment and vat rate dropdown in invoice item form.
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#invoice_id").change(function()
	{
		var invid = $(this).val();
		$("#account_assignment").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$.getJSON("<?php echo url_lang::base() ?>json/get_accounts_for_invoice/" + invid, function(data)
		{
			var options = [];
			options.push('<option value="');
			options.push(0);
			options.push('">');
			options.push('<?php echo __('Default') ?>');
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
		
		$("#vat_rate").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$.getJSON("<?php echo url_lang::base() ?>json/get_vat_rates_for_date/" + invid, function(data)
		{
			var options = [];
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(val['id']);
				options.push('">');
				options.push(val['name']);
				options.push('</option>');
			});
			$("#vat_rate").html(options.join(''));
		});
	});