<?php
/**
 * Voip javascript view.
 * Loads options for dropdowns, shows/hides inputs
 *  
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$('#provider').change(function ()
	{	
		var provider = $(this).val();
		
		$("#number").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$("#type").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		$("#fee_id").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_voip_available_numbers/" + 
					<?php echo $member_id ?> + "/" + provider, function(data)
		{
			var options = [];
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(key);
				options.push('">');
				options.push(val);
				options.push('</option>');
			});
			$("#number").html(options.join(''));
		});
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_voip_members_existing_numbers_info/" + 
					<?php echo $member_id ?> + "/" + provider, function(data)
		{
			if (data['exists'] == true)
			{
				if (data['type'] == <?php echo Voip_Factory::PREPAID ?>)
				{
					var id = <?php echo Voip_Factory::PREPAID ?>;
					var name = "<?php echo __('Prepaid') ?>";
				}
				else
				{
					var id = <?php echo Voip_Factory::POSTPAID ?>;
					var name = "<?php echo __('Postpaid') ?>";
				}

				$("#type").html('<option value="' + id + '">' + name + '</option>').change();
			}
			else
			{
				$.getJSON("<?php echo url_lang::base() ?>json/get_voip_providers_types/" + provider, function(data)
				{
					var options = [];
					$.each(data, function(key, val)
					{
						options.push('<option value="');
						options.push(key);
						options.push('">');
						options.push(val);
						options.push('</option>');
					});
					$("#type").html(options.join('')).change();
				});
			}
		});
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_voip_providers_fees/" + provider, function(data)
		{
			var options = [];
			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(key);
				options.push('">');
				options.push(val);
				options.push('</option>');
			});
			$("#fee_id").html(options.join('')).change();
		});
	}).change();
	
	$('#type').change(function ()
	{	
		var type = $(this).val();
		var provider = $('#provider').val();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_voip_members_existing_numbers_info/" + 
					<?php echo $member_id ?> + "/" + provider, function(data)
		{
			if((type == <?php echo Voip_Factory::POSTPAID ?>) && (data['exists'] == false))
			{
				$('th.fee_id').parent().show();
				$('th.to').parent().show();
				$('th.from').parent().show();
				$('th.period').parent().show();
			}
			else
			{
				$('th.fee_id').parent().hide();
				$('th.to').parent().hide();
				$('th.from').parent().hide();
				$('th.period').parent().hide();
			}
		});
	}).change();