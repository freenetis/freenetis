<?php
/**
 * Members fees add/edit javascript view.
 * Sets up times.
 * 
 * @author David Raska
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	var fee_types = {
		<?php
		foreach ($types AS $id => $type)
		{
			echo "$id: $type,";
		}
		?>
	};

	$("#fee_type").live('change', function (){
		var par = $(this).parent().parent().parent();
		var type = $(this).val();
		par.find("#fee").val("");

		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_type/", {'type': type}, function (data){
			
			var first_option = $("#fee_id option:first").clone();
			par.find("#fee_id").html(first_option);
			
			$.each(data, function (index, fee){
				par.find("#fee_id").append('<option value="' + fee.id + '">' + fee.name + '</option>');
			});
		});		
	});

	var $fee_loading = null;

	$('#fee_id').live('change keyup', function(){
		var par = $(this).parent().parent().parent();
		if ($fee_loading != null)
		{
			$fee_loading.abort();
		}
		var value = $(this).val();

		if (fee_types[value] == <?php echo $internet_enum; ?>)
		{
			par.find("th.speedclass_id").addClass('label_required');
			par.find("#speedclass_id").addClass('required');
			par.find("#speedclass_id").parent().parent().show();
		}
		else
		{
			par.find("th.speedclass_id").removeClass('label_required');
			par.find("#speedclass_id").removeClass('required');
			par.find("#speedclass_id").parent().parent().hide();
		}

		// reload devices templates

		$fee_loading = $.getJSON('<?php echo url_lang::base() ?>json/get_fee_by_id/', {'id': value}, function(data)
		{
			if (typeof data.fee === 'undefined')
			{
				$('#fee').val('');
			}
			else
			{
				$('#fee').val(data.fee);
			}

			if (typeof data.speed_class === 'undefined')
			{
				$('#speedclass_id').val('');
			}
			else
			{
				$('#speedclass_id').val(data.speed_class);
			}

			$fee_loading = null;
		});
	}).change();

	$("#invoicing").live('change', function (){
		var invoicing = $(this).is(':checked');

		$("#invoicing_auto, #invoicing_period, #invoicing_type, #account_assignment_id, #order_id, #invoicing_grouped, #invoicing_with_date").parent().parent().toggle(invoicing);
	});

	$("#invoicing").trigger('change');

	$('#member_id').live('change', function () {
		var member_id = $(this).val();
		
		var first_option = $("#contract_id option:first")[0].outerHTML;

		$("#contract_id").html('<option value=""><?php echo __('Loading data, please wait') ?>...</option>');

		$.getJSON("<?php echo url_lang::base() ?>json/get_contracts_by_member/", {'member_id': member_id}, function (data){
			var options = [];
			
			options.push(first_option);
			
			$.each(data, function(key, val)
			{
				options.push('<option value="'+key+'">'+val+'</option>');
			});

			$("#contract_id").html(options.join(''));
		});
	});