<?php

/**
 * Adding of member
 * 
 * @author Michal Kliment, Jakub Juračka
 */

// IDE complementation
if (FALSE) : ?><script type="text/javascript">
		<?php endif

		?>

		var membername = "";

		$("#title1, #name, #middle_name, #surname, #title2").live('keyup', function() {

			if ($("#membername").val() == membername) {
				var input_parts = [];
				input_parts.push($("#title1").val());
				input_parts.push($("#name").val());
				input_parts.push($("#middle_name").val());
				input_parts.push($("#surname").val());
				input_parts.push($("#title2").val());

				var output_parts = [];

				for (i in input_parts) {
					if (input_parts[i] != "")
						output_parts.push(input_parts[i]);
				}

				membername = output_parts.join(" ");

				$("#membername").val(membername);
			}
		});

		$("#title1, #name, #middle_name, #surname, #title2").live('change', function() {
			$(this).trigger('keyup');
		});


		$("#login").autocomplete({
			source: function(request, response) {
				$.getJSON("<?php echo url_lang::base() ?>json/get_available_logins/", {
						'name': $("#name").val(),
						'surname': $("#surname").val()
					},
					function(data) {
						response(data);
					}
				);
			},
			minLength: 0,
			select: function(event, ui) {
				$("#login").trigger('change');
			}
		});

		$("#login").live('click', function() {
			$("#login").autocomplete("search", "");
		});

		$("#sequence_id").live('change', function() {
			$.getJSON("<?php echo url_lang::base() ?>json/get_sequence_number/", {
				sequence_id: $(this).val()
			}, function(data) {
				$("#order_number").val(data);
			});
		});

		$("#sequence_id").trigger('change');

		$("#fee_id").live('change', function() {

			$.getJSON("<?php echo url_lang::base() ?>json/get_fee_by_id/", {
				'id': $(this).val()
			}, function(data) {
				if (data.default_amount)
					$("#amount").val(data.default_amount);

				if (data.default_speed_class_id)
					$("#speed_class_id").val(data.default_speed_class_id);

				$("#deactivation_date").val('2033-12-31');

				if (data.default_invoicing) {
					$("#invoicing").prop('checked', true);
					$("#invoicing").trigger('change');

					$("#invoicing_auto").prop('checked', data.default_invoicing_auto);

					if (data.default_invoicing_period)
						$("#invoicing_period").val(data.default_invoicing_period);

					if (data.default_invoicing_type)
						$("#invoicing_type").val(data.default_invoicing_type);

					if (data.default_account_assignment_id)
						$("#account_assignment_id").val(data.default_account_assignment_id);

					if (data.default_order_id)
						$("order_id").val(data.default_order_id);

					if (data.default_invoicing_grouped_type)
						$("#invoicing_grouped").val(data.default_invoicing_grouped_type);

					$("#invoicing_with_date").prop('checked', data.default_invoicing_with_date);
				}
			});

		});

		$("#contract_id").live("change", function() {
			$.getJSON("<?php echo url_lang::base() ?>json/get_contract_by_id/", {
				'id': $(this).val()
			}, function(contract) {
				if (contract.id) {
					var deactivation_date = "";

					if (!contract.auto_switch_to_indefinite) {
						deactivation_date = contract.end_date;
					} else {
						deactivation_date = "<?php echo Settings::get('fee_default_date_to') ?>";
					}
					
					$('#auto_switch_to_indefinite').prop('checked', contract.auto_switch_to_indefinite);

					$("#deactivation_date").val(deactivation_date);
				}
			});
		});

		$('#auto_switch_to_indefinite').live('change', auto_switch_to_indefinite);

		function auto_switch_to_indefinite()
		{
			var obj = $('#auto_switch_to_indefinite');

			if($(obj).is(':checked'))
			{
				$("#deactivation_date").val('2033-12-31');
			}
			else
			{
				var activationDate = new Date($("#activation_date")[0].value);
				activationDate = new Date(activationDate - 86400000); 				// minus one day
				var year = activationDate.getFullYear() + 2; 						// plus two years
				var month = activationDate.getMonth() < 9 ? '0' + (activationDate.getMonth() + 1) : activationDate.getMonth();
				var day = activationDate.getDate();
				$("#deactivation_date").val(year + '-' + month + '-' + (day < 9 ? '0' + (day) : day));
			}
		}

		$('#add_contract').live('change', add_contract);

		function add_contract()
		{
			var obj = $('#add_contract');

			var required = 
			[
				'contract_num',
				'start_date',
				'end_date'
			];
			if($(obj).is(':checked'))
			{
				$('.contract_num').show();
				$('.contract_comment').show();
				$('.start_date').show();
				$('.end_date').show();
				$('.duration').show();
				$('.auto_switch_to_indefinite').show();

				// Set required
				$(required).each(function(i, val) {
					$('th.' + val).addClass('label_required');
					var inp = $('td.' + val).children()[0];
					$(inp).addClass('required');
				});
			}
			else
			{
				$('.contract_num').hide();
				$('.contract_comment').hide();
				$('.start_date').hide();
				$('.end_date').hide();
				$('.duration').hide();
				$('.auto_switch_to_indefinite').hide();

				//Unset required
				$(required).each(function(i, val) {
					$('th.' + val).removeClass('label_required');
					var inp = $('td.' + val).children()[0];
					$(inp).removeClass('required');
				});
			}
		}

		$('#add_fee').live('change', add_fee);

		function add_fee() {
			var obj = $('#add_fee')

			var required = [
				'fee_id',
				'activation_date',
				'deactivation_date',
			];

			if ($(obj).is(":checked")) {
				$('#group-4').show();
				$('.group-4-items').show();

				$('.fee_type_id').show();
				$('.fee_id').show();
				$('.amount').show();
				$('.minimal_invoice_amount').show();
				$('.minimal_fulfilment_amount').show();
				$('.activation_date').show();
				$('.deactivation_date').show();
				$('.deactivation_date').show();
				$('.speed_class_id').show();

				//Set required
				$(required).each(function(i, val) {
					$('th.' + val).addClass('label_required');
					var inp = $('td.' + val).children()[0];
					$(inp).addClass('required');
				});
			} else {
				$('#group-4').hide();
				$('.group-4-items').hide();

				$('.fee_type_id').hide();
				$('.fee_id').hide();
				$('.amount').hide();
				$('.minimal_invoice_amount').hide();
				$('.minimal_fulfilment_amount').hide();
				$('.activation_date').hide();
				$('.deactivation_date').hide();
				$('.speed_class_id').hide();

				//Unset required
				$(required).each(function(i, val) {
					$('th.' + val).removeClass('label_required');
					var inp = $('td.' + val).children()[0];
					$(inp).removeClass('required');
				});
			}
		}

		// Set same activation date for fee and contract
		$('#activation_date').live('change', function() {
			var d = new Date($(this).val());
			var year = d.getFullYear() + 2;
			var month = d.getMonth() < 9 ? '0' + (d.getMonth() + 1) : d.getMonth();
			var day = d.getDate();

			if(!$('#auto_switch_to_indefinite').is(':checked'))
			{
				$('#deactivation_date').val(year + '-' + month + '-' + day);
			}
		});

		$('#start_date').live('change', function()
		{
			$('#activation_date').val($(this).val());
			let startDate = new Date ($(this).val());
			startDate = new Date(startDate - 86400000);
			var year = startDate.getFullYear() + 2;
			var month = startDate.getMonth() < 9 ? '0' + (startDate.getMonth() + 1) : startDate.getMonth();
			var day = startDate.getDate();
			$('#end_date').val(year + '-' + month + '-' + (day < 9 ? '0' + day : day));
		});

		$('#activation_date').trigger('change');
		$('#deactivation_date').trigger('change');

		$('#type').live('change', function() {
			var value = $(this).val();

			if (value == <?= Member_Model::TYPE_WAITING ?>) {
				if (!($("#add_fee").is(':checked'))) {
					$("#add_fee").prop('checked', true);
					add_fee();
				}
			}
		});

		$("#add_fee").trigger('change');
		$("#add_contract").trigger('change');
		$("#auto_switch_to_indefinite").trigger('change');
		$('#start_date').trigger('change');