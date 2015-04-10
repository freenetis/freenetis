<?php
/**
 * Contract's dates and duration
 * 
 * @author Michal Kliment
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$("#duration").live('change', function (){
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_contract_dates_by_duration/", {'start_date': $("#start_date").val(), 'duration': $("#duration").val()}, function (data){
			$("#start_date").val(data.start_date);
			$("#end_date").val(data.end_date);
		});
		
	});
	
	$("#duration").live('keyup', function (){
		$("#duration").trigger('change');
	});
	
	$("#start_date, #end_date").live('change', function (){
		
		$.getJSON("<?php echo url_lang::base() ?>json/get_contract_duration_by_dates/", {'start_date': $("#start_date").val(), 'end_date': $("#end_date").val()}, function (data){
			$("#duration").val(data.duration);
		});
	});
	
	$("#duration").trigger('change');