<?php
/**
 * Adding of member
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	var membername = "";
	
	$("#title1, #name, #middle_name, #surname, #title2").live('keyup', function (){
		
		if ($("#membername").val() == membername)
		{
			var input_parts = [];
			input_parts.push($("#title1").val());
			input_parts.push($("#name").val());
			input_parts.push($("#middle_name").val());
			input_parts.push($("#surname").val());
			input_parts.push($("#title2").val());

			var output_parts = [];

			for (i in input_parts)
			{
				if (input_parts[i] != "")
					output_parts.push(input_parts[i]);
			}

			membername = output_parts.join(" ");

			$("#membername").val(membername);
		}
	});
	
	$("#title1, #name, #middle_name, #surname, #title2").live('change', function (){
		$(this).trigger('keyup');
	});
	
	
	$("#login").autocomplete({
		source: function (request, response) {
			$.getJSON("<?php echo url_lang::base() ?>json/get_available_logins/",
				{'name': $("#name").val(), 'surname': $("#surname").val()},
				function (data){
					response(data);
				}
			);
		},
		minLength: 0,
		select: function (event, ui) {
			$("#login").trigger('change');
		}
	});
	
	$("#login").live('click', function (){
		$("#login").autocomplete("search", "");
	});
	
	$("#sequence_id").live('change', function (){
		$.getJSON("<?php echo url_lang::base() ?>json/get_sequence_number/", {sequence_id: $(this).val()}, function (data) {
			$("#order_number").val(data);
		});
	});
	
	$("#sequence_id").trigger('change');