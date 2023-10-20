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
				$("#membername").trigger('change');
			}
		});

		$("#title1, #name, #middle_name, #surname, #title2").live('change', function() {
			$(this).trigger('keyup');
		});

		$("#membername").live('change', function() {
			$("#phone_group_name").val($(this).val());
			console.log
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

		var preapproved_id = '<?= $preapproved_id ?>';
			var path = '<?= $url_path ?>'.split('/');

		$('#type').live('change', function() {
			var value = $(this).val();

			if(value == preapproved_id && (path.length < 2 ||  
				(path.length > 1 && value != path[1])))
			{
				import_id = path.length > 0 && path[0].toString().length > 0 ? path[0] : '0';
				window.location.href = '<?= url::base() . "/members/add/" ?>' + import_id + '/' + preapproved_id;
			}
			else if (value != preapproved_id && path.length > 1 && preapproved_id == path[1])
			{
				import_id = path.length > 0 && path[0].toString().length > 0 ? path[0] : '';
				window.location.href = '<?= url::base() . "/members/add/" ?>' + import_id + '/' + value;
			}

			if (value == <?= Member_Model::TYPE_WAITING ?>) {
				if (!($("#fee_add").is(':checked'))) {
					$("#fee_add").prop('checked', true);
					fee_add();
				}
			}
		});

		$('input[name="start_date"]').live('change', function(){
			t_data.start_date = $(this).val();
		});

		$('input[name="end_date"]').live('change', function(){
			t_data.end_date = $(this).val();
		});

		$('input[name="duration"]').live('change', function(){
			t_data.duration = $(this).val();
		});

		$('#contract_add').live('change', function () {
			var required = 
			[
				'contract_num',
				'start_date'
			];

			var isOn = $(this).is(":checked");
		
			$('.contract_num').toggle(isOn);
			$('.contract_comment').toggle(isOn);
			$('.start_date').toggle(isOn);
			$('.end_date').toggle(isOn);
			$('.duration').toggle(isOn);
			$('.auto_switch_to_indefinite').toggle(isOn);

			// Set required
			$(required).each(function(i, val) {
				$('th.' + val).toggleClass('label_required', isOn);
				var inp = $('td.' + val).children()[0];
				$(inp).toggleClass('required', isOn);
			});
		});

		$('#start_date, #duration, #auto_switch_to_indefinite').live('change', function() {
			var start_date = $("#start_date").val();
			var duration = parseInt($("#duration").val());
			var auto_switch_to_indefinite = $('#auto_switch_to_indefinite').is(':checked');

			if (duration)
			{
				var date = new Date(start_date);
				date.setMonth(date.getMonth() + duration);
				date.setDate(date.getDate() - 1);
				
				end_date = date_format(
					date.getFullYear(),
					date.getMonth() + 1,
					date.getDate()
				);
			}
			else
			{
				end_date = "";
			}

			$("#end_date").toggleClass("required", duration > 0);
			$("th.end_date").toggleClass("label_required", duration > 0);
			$("#end_date").trigger('change');

			$("#end_date").val(end_date);
			$('#fee_activation_date').val(start_date);
			
			if (!auto_switch_to_indefinite)
				$('#fee_deactivation_date').val(end_date);
			else
				$('#fee_deactivation_date').val("");
		});

		$('#duration').live('keyup', function() {
			$(this).trigger('change');
		});

		$('#fee_add').live('change', fee_add);

		function fee_add() {
			var required = [
				'fee_id',
				'fee_activation_date'
			];

			var isOn = $('#fee_add').is(":checked")

			$('#group-4').toggle(isOn);
			$('.group-4-items').toggle(isOn);

			$('#group-5').toggle(isOn);
			$('.group-5-items').toggle(isOn);

			$('.fee_id').toggle(isOn);
			$('.fee_amount').toggle(isOn);
			$('.fee_minimal_invoice_amount').toggle(isOn);
			$('.fee_minimal_fulfilment_amount').toggle(isOn);
			$('.fee_activation_date').toggle(isOn);
			$('.fee_deactivation_date').toggle(isOn);
			$('.fee_deactivation_date').toggle(isOn);
			$('.fee_speed_class_id').toggle(isOn);
			$('.fee_cto_connection_type').toggle(isOn);
			$('.fee_comment').toggle(isOn);

			//Set required
			$(required).each(function(i, val) {
				$('th.' + val).toggleClass('label_required', isOn);
				$('#' + val).addClass('required');
			});

			$("#fee_id").trigger('change');
		}

		$("#fee_id").live('change', function() {

			$.getJSON("<?php echo url_lang::base() ?>json/get_fee_by_id/", {
				'id': $(this).val()
			}, function(data) {
				if (data.default_amount)
					$("#fee_amount").val(data.default_amount);

				if (data.default_speed_class_id)
				{
					$("#fee_speed_class_id").val(data.default_speed_class_id).trigger('change')
				}

				if (data.default_cto_connection_type)
					$("#fee_cto_connection_type").val(data.default_cto_connection_type);

				if (data.default_invoicing) {
					$("#invoicing").prop('checked', true);
					$("#invoicing").trigger('change');

					$("#invoicing_auto").prop('checked', data.default_invoicing_auto);

					if (data.default_invoicing_period)
						$("#invoicing_period").val(data.default_invoicing_period).trigger('change');

					if (data.default_invoicing_type)
						$("#invoicing_type").val(data.default_invoicing_type).trigger('change');

					if (data.default_account_assignment_id)
						$("#account_assignment_id").val(data.default_account_assignment_id).trigger('change');

					if (data.default_order_id)
						$("order_id").val(data.default_order_id).trigger('change');

					if (data.default_invoicing_grouped_type)
						$("#invoicing_grouped").val(data.default_invoicing_grouped_type).trigger('change');

					$("#invoicing_with_date").prop('checked', data.default_invoicing_with_date);
				}

				var isInternet = (['<?php echo implode("','", explode(';', Settings::get('fee_types_internet'))) ?>'].includes(data.type_id));
				var hasPhoneGroup = (
					data.type_id == <?php echo (int) Settings::get('fee_type_vpn') ?> ||
					data.type_id == <?php echo (int) Settings::get('fee_type_voip') ?>
				);

				var states = {
					"fee_speed_class_id": isInternet,
					"fee_cto_connection_type": isInternet,
					"phone_group_name": hasPhoneGroup,
					"phone_group_type": hasPhoneGroup,
				}

				for (id in states)
				{
					$("#" + id).toggleClass("required", states[id]);
					$("th." + id).toggleClass("label_required", states[id]);
					$("#" + id).parent().parent().toggle(states[id]);
					$("#" + id).trigger('change');
				}

				$('#group-4').toggle(hasPhoneGroup);
				$('.group-4-items').toggle(hasPhoneGroup);
			});

		});

		$("#invoicing").live('change', function (){
			var isOn = $(this).is(":checked");

			["invoicing_type", "invoicing_period"].forEach(id => {
				$("#" + id).toggleClass("required", isOn);
				$("th." + id).toggleClass("label_required", isOn);
				$("#" + id).trigger('change');
			})
		});

		$("#fee_add").trigger('change');
		$("#contract_add").trigger('change');
		$("#auto_switch_to_indefinite").trigger('change');
		$('#start_date').trigger('change');
		$("#fee_id").trigger('change');