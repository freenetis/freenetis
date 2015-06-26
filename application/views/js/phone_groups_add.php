<?php

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	$("#member_id").bind('change keyup', function()
	{
		if ($(this).val() != "")
		{
			$("#name").val($("#member_id option:selected").text());
		}
		else
		{
			$("#name").val("");
		}
	});