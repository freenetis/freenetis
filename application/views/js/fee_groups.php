<?php
/**
 * Fee groups javascript view.
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	$("#cto_connection_type_id").live('change', function (){
		var cto_connection_type_id = $(this).val();
		
		var fees = $('#fees').find('option').map(function() {
			return parseInt($(this).val());
		}).get();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_cto_connection_type/", {
			'cto_connection_type_id': cto_connection_type_id
		}, function(data) {
			
			$("#fees").html("");
			$("#fees_options").html("");
			
			select_multiple["fees"] = [];
			select_multiple["fees_options"] = [];

			for (id in data)
			{
				var select = fees.includes(data[id].id) ? "fees" : "fees_options";
				
				$("<option>")
					.attr('value', data[id].id)
					.text(data[id].name)
					.appendTo($("#" + select));

				select_multiple[select].push({'key': data[id].id, 'value': data[id].name});
			}
		});
	});

$("#cto_connection_type_id").trigger('change');
