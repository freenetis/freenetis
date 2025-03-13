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
	  	return $(this).val();
	  }).get();
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_fees_by_cto_connection_type/", {
			'cto_connection_type_id': cto_connection_type_id
		}, function(data) {
			
			$("#fees").html("");
			$("#fees_options").html("");
			
			for (id in data)
			{
				var select = fees.includes(data[id].id) ? "#fees" : "#fees_options";
				
				$("<option>")
					.attr('value', data[id].id)
					.text(data[id].name)
					.appendTo($(select));
			}
			
		});
	});

$("#cto_connection_type_id").trigger('change');
